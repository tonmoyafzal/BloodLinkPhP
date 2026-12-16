<?php
// MODEL: all user-related database queries live here.
class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(string $role = '', string $status = ''): array
    {
        $sql = 'SELECT * FROM users WHERE 1=1';
        $params = [];

        if ($role !== '') {
            $sql .= ' AND role = :role';
            $params['role'] = $role;
        }
        if ($status !== '') {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute(['email' => trim($email)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findFirstActiveByRole(string $role): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE role = :role AND status = 'active' ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute(['role' => $role]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password, role, phone, area, address, blood_group, last_donation_date, available, status)
             VALUES (:name, :email, :password, :role, :phone, :area, :address, :blood_group, :last_donation_date, :available, :status)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'phone' => $data['phone'],
            'area' => $data['area'],
            'address' => $data['address'] ?? null,
            'blood_group' => $data['blood_group'] ?? null,
            'last_donation_date' => $data['last_donation_date'] ?: null,
            'available' => $data['available'] ?? 1,
            'status' => $data['status'] ?? 'active',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateDonorProfile(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET name = :name, email = :email, phone = :phone, blood_group = :blood_group,
                 area = :area, last_donation_date = :last_donation_date, available = :available
             WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'blood_group' => $data['blood_group'],
            'area' => $data['area'],
            'last_donation_date' => $data['last_donation_date'] ?: null,
            'available' => $data['available'],
        ]);
    }

    public function updateHospitalProfile(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET name = :name, address = :address, area = :area, phone = :phone, email = :email
             WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'address' => $data['address'],
            'area' => $data['area'],
            'phone' => $data['phone'],
            'email' => $data['email'],
        ]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET status = :status WHERE id = :id');
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function countPending(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    }

    public function countActiveByRole(string $role): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = :role AND status = 'active'");
        $stmt->execute(['role' => $role]);
        return (int)$stmt->fetchColumn();
    }

    public function countDonorsByBloodGroup(): array
    {
        $stmt = $this->db->query(
            "SELECT blood_group, COUNT(*) AS cnt
             FROM users
             WHERE role = 'donor' AND blood_group IS NOT NULL
             GROUP BY blood_group"
        );
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[$row['blood_group']] = (int)$row['cnt'];
        }
        return $map;
    }

    public function searchAvailableDonors(string $bloodGroup = '', string $area = ''): array
    {
        $sql = "SELECT id, name, blood_group, area, last_donation_date, phone
                FROM users
                WHERE role = 'donor' AND status = 'active' AND available = 1";
        $params = [];

        if ($bloodGroup !== '') {
            $sql .= ' AND blood_group = :blood_group';
            $params['blood_group'] = $bloodGroup;
        }
        if ($area !== '') {
            $sql .= ' AND LOWER(area) LIKE LOWER(:area)';
            $params['area'] = '%' . trim($area) . '%';
        }

        $sql .= ' ORDER BY id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
