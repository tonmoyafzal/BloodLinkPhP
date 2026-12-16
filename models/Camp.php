<?php
// MODEL: all donation camp queries live here.
class Camp
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function upcoming(): array
    {
        $stmt = $this->db->query(
            'SELECT c.*, u.name AS hospital_name
             FROM camps c
             INNER JOIN users u ON u.id = c.hospital_id
             WHERE c.camp_date >= CURDATE()
             ORDER BY c.camp_date ASC, c.id DESC'
        );
        return $stmt->fetchAll();
    }

    public function findByHospital(int $hospitalId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM camps WHERE hospital_id = :hospital_id ORDER BY camp_date DESC, id DESC'
        );
        $stmt->execute(['hospital_id' => $hospitalId]);
        return $stmt->fetchAll();
    }

    public function findForHospital(int $id, int $hospitalId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM camps WHERE id = :id AND hospital_id = :hospital_id');
        $stmt->execute(['id' => $id, 'hospital_id' => $hospitalId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $hospitalId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO camps (hospital_id, title, camp_date, location, details)
             VALUES (:hospital_id, :title, :camp_date, :location, :details)'
        );
        $stmt->execute([
            'hospital_id' => $hospitalId,
            'title' => $data['title'],
            'camp_date' => $data['camp_date'],
            'location' => $data['location'],
            'details' => $data['details'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, int $hospitalId, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE camps
             SET title = :title, camp_date = :camp_date, location = :location, details = :details
             WHERE id = :id AND hospital_id = :hospital_id'
        );
        return $stmt->execute([
            'id' => $id,
            'hospital_id' => $hospitalId,
            'title' => $data['title'],
            'camp_date' => $data['camp_date'],
            'location' => $data['location'],
            'details' => $data['details'],
        ]);
    }

    public function delete(int $id, int $hospitalId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM camps WHERE id = :id AND hospital_id = :hospital_id');
        return $stmt->execute(['id' => $id, 'hospital_id' => $hospitalId]);
    }
}
