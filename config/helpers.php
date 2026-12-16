<?php
// Shared helper functions for escaping, validation, flash messages, and session auth.

const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $action, array $params = []): void
{
    $query = array_merge(['action' => $action], $params);
    header('Location: index.php?' . http_build_query($query));
    exit;
}

function setFlash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function setCurrentUser(array $user): void
{
    unset($user['password']);
    $_SESSION['user'] = $user;
}

function requireRole(string $role): array
{
    $user = currentUser();
    if (!$user) {
        setFlash('Please log in to access this page.', 'error');
        redirect('login');
    }
    if ($user['role'] !== $role) {
        setFlash('Access denied. You are logged in as ' . strtoupper($user['role']) . '.', 'error');
        redirect(homeActionForRole($user['role']));
    }
    return $user;
}

function homeActionForRole(string $role): string
{
    return match ($role) {
        'admin' => 'admin_dashboard',
        'donor' => 'donor_dashboard',
        'patient' => 'patient_my_requests',
        'hospital' => 'hospital_stock',
        default => 'home',
    };
}

function isValidPhone(string $phone): bool
{
    $cleaned = preg_replace('/[\s\-\(\)]/', '', $phone);
    if ($cleaned === null) {
        return false;
    }
    $bdMatch = preg_match('/^(\+?880|0)?1[3-9]\d{8}$/', $cleaned) === 1;
    $generalMatch = preg_match('/^\+?[0-9]{10,14}$/', $cleaned) === 1;
    return $bdMatch || $generalMatch;
}

function isValidBags($bags, bool $allowZero = false): bool
{
    if ($bags === '' || $bags === null || filter_var($bags, FILTER_VALIDATE_INT) === false) {
        return false;
    }
    $num = (int)$bags;
    return $allowZero ? $num >= 0 : $num >= 1;
}

function isNotFutureDate(string $dateStr): bool
{
    if ($dateStr === '') {
        return true;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    if (!$dt || $dt->format('Y-m-d') !== $dateStr) {
        return false;
    }
    return $dateStr <= date('Y-m-d');
}

function isNotPastDate(string $dateStr): bool
{
    if ($dateStr === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    if (!$dt || $dt->format('Y-m-d') !== $dateStr) {
        return false;
    }
    return $dateStr >= date('Y-m-d');
}
