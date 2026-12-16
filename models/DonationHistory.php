<?php
// MODEL: verified donor donation history queries live here.
class DonationHistory
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByDonor(int $donorId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM donation_history WHERE donor_id = :donor_id ORDER BY donation_date DESC, id DESC'
        );
        $stmt->execute(['donor_id' => $donorId]);
        return $stmt->fetchAll();
    }
}
