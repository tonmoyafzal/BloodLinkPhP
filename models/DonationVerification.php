<?php
// MODEL: hospital donation verification queries live here.
class DonationVerification
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function pendingByHospital(int $hospitalId): array
    {
        $stmt = $this->db->prepare(
            "SELECT dv.*, u.name AS donor_name
             FROM donation_verifications dv
             INNER JOIN users u ON u.id = dv.donor_id
             WHERE dv.hospital_id = :hospital_id AND dv.status = 'Pending'
             ORDER BY dv.id DESC"
        );
        $stmt->execute(['hospital_id' => $hospitalId]);
        return $stmt->fetchAll();
    }

    public function verify(int $id, int $hospitalId, string $hospitalName): ?array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT dv.*, u.name AS donor_name
                 FROM donation_verifications dv
                 INNER JOIN users u ON u.id = dv.donor_id
                 WHERE dv.id = :id AND dv.hospital_id = :hospital_id AND dv.status = 'Pending'
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $id, 'hospital_id' => $hospitalId]);
            $verification = $stmt->fetch();

            if (!$verification) {
                $this->db->rollBack();
                return null;
            }

            $upd = $this->db->prepare(
                "UPDATE donation_verifications SET status = 'Verified' WHERE id = :id"
            );
            $upd->execute(['id' => $id]);

            $hist = $this->db->prepare(
                "INSERT INTO donation_history (donor_id, hospital_id, hospital_name, blood_group, donation_date, status)
                 VALUES (:donor_id, :hospital_id, :hospital_name, :blood_group, :donation_date, 'Verified')"
            );
            $hist->execute([
                'donor_id' => $verification['donor_id'],
                'hospital_id' => $hospitalId,
                'hospital_name' => $hospitalName,
                'blood_group' => $verification['blood_group'],
                'donation_date' => $verification['donation_date'],
            ]);

            $userUpd = $this->db->prepare(
                'UPDATE users SET last_donation_date = :donation_date WHERE id = :donor_id'
            );
            $userUpd->execute([
                'donation_date' => $verification['donation_date'],
                'donor_id' => $verification['donor_id'],
            ]);

            $this->db->commit();
            return $verification;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function reject(int $id, int $hospitalId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE donation_verifications
             SET status = 'Rejected'
             WHERE id = :id AND hospital_id = :hospital_id AND status = 'Pending'"
        );
        return $stmt->execute(['id' => $id, 'hospital_id' => $hospitalId]);
    }
}
