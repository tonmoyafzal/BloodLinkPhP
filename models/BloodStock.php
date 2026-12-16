<?php
// MODEL: hospital blood stock queries live here.
class BloodStock
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getByHospital(int $hospitalId): array
    {
        $stmt = $this->db->prepare(
            'SELECT blood_group, bags, updated_at FROM blood_stock WHERE hospital_id = :hospital_id'
        );
        $stmt->execute(['hospital_id' => $hospitalId]);
        $rows = $stmt->fetchAll();

        $stock = [];
        foreach (BLOOD_GROUPS as $bg) {
            $stock[$bg] = ['bags' => 0, 'updated_at' => 'Not updated yet'];
        }
        foreach ($rows as $row) {
            $stock[$row['blood_group']] = [
                'bags' => (int)$row['bags'],
                'updated_at' => date('Y-m-d H:i', strtotime($row['updated_at'])),
            ];
        }
        return $stock;
    }

    public function upsert(int $hospitalId, string $bloodGroup, int $bags): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO blood_stock (hospital_id, blood_group, bags)
             VALUES (:hospital_id, :blood_group, :bags)
             ON DUPLICATE KEY UPDATE bags = VALUES(bags), updated_at = CURRENT_TIMESTAMP'
        );
        return $stmt->execute([
            'hospital_id' => $hospitalId,
            'blood_group' => $bloodGroup,
            'bags' => $bags,
        ]);
    }
}
