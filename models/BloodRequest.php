<?php
// MODEL: all blood request and donor response queries live here.
class BloodRequest
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT * FROM blood_requests ORDER BY id DESC');
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM blood_requests WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPending(int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM blood_requests WHERE status = 'Pending' ORDER BY id DESC LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findApprovedUrgent(int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM blood_requests WHERE status = 'Approved' AND urgency = 'urgent' ORDER BY id DESC LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findMatchingForDonor(int $donorId, ?string $bloodGroup): array
    {
        $sql = "SELECT br.*,
                    EXISTS(
                        SELECT 1 FROM request_responses rr
                        WHERE rr.request_id = br.id AND rr.donor_id = :donor_id
                    ) AS has_responded
                FROM blood_requests br
                WHERE br.status = 'Approved'";
        $params = ['donor_id' => $donorId];

        if ($bloodGroup !== null && $bloodGroup !== '') {
            $sql .= ' AND br.blood_group = :blood_group';
            $params['blood_group'] = $bloodGroup;
        }

        $sql .= ' ORDER BY br.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countMatchingForDonor(?string $bloodGroup): int
    {
        $sql = "SELECT COUNT(*) FROM blood_requests WHERE status = 'Approved'";
        $params = [];
        if ($bloodGroup !== null && $bloodGroup !== '') {
            $sql .= ' AND blood_group = :blood_group';
            $params['blood_group'] = $bloodGroup;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findByPatient(int $patientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT br.*, COUNT(rr.id) AS response_count
             FROM blood_requests br
             LEFT JOIN request_responses rr ON rr.request_id = br.id
             WHERE br.patient_id = :patient_id
             GROUP BY br.id
             ORDER BY br.id DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO blood_requests (patient_id, patient_name, blood_group, bags, hospital, area, urgency, contact, notes, status)
             VALUES (:patient_id, :patient_name, :blood_group, :bags, :hospital, :area, :urgency, :contact, :notes, 'Pending')"
        );
        $stmt->execute([
            'patient_id' => $data['patient_id'],
            'patient_name' => $data['patient_name'],
            'blood_group' => $data['blood_group'],
            'bags' => $data['bags'],
            'hospital' => $data['hospital'],
            'area' => $data['area'],
            'urgency' => $data['urgency'],
            'contact' => $data['contact'],
            'notes' => $data['notes'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateForPatient(int $id, int $patientId, int $bags, string $hospital): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE blood_requests
             SET bags = :bags, hospital = :hospital
             WHERE id = :id AND patient_id = :patient_id AND status NOT IN ('Fulfilled', 'Cancelled')"
        );
        return $stmt->execute([
            'id' => $id,
            'patient_id' => $patientId,
            'bags' => $bags,
            'hospital' => $hospital,
        ]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE blood_requests SET status = :status WHERE id = :id');
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }

    public function updateStatusForPatient(int $id, int $patientId, string $status): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE blood_requests SET status = :status WHERE id = :id AND patient_id = :patient_id'
        );
        return $stmt->execute(['id' => $id, 'patient_id' => $patientId, 'status' => $status]);
    }

    public function countByStatus(string $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM blood_requests WHERE status = :status');
        $stmt->execute(['status' => $status]);
        return (int)$stmt->fetchColumn();
    }

    public function addResponse(int $requestId, int $donorId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO request_responses (request_id, donor_id) VALUES (:request_id, :donor_id)'
        );
        return $stmt->execute(['request_id' => $requestId, 'donor_id' => $donorId]);
    }

    public function getResponses(int $requestId): array
    {
        $stmt = $this->db->prepare(
            'SELECT rr.responded_at, u.name AS donor_name, u.blood_group, u.area, u.phone
             FROM request_responses rr
             INNER JOIN users u ON u.id = rr.donor_id
             WHERE rr.request_id = :request_id
             ORDER BY rr.id DESC'
        );
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->fetchAll();
    }

    public function statsByBloodGroup(string $fromDate = '', string $toDate = ''): array
    {
        $where = 'WHERE 1=1';
        $params = [];
        if ($fromDate !== '') {
            $where .= ' AND DATE(created_at) >= :from_date';
            $params['from_date'] = $fromDate;
        }
        if ($toDate !== '') {
            $where .= ' AND DATE(created_at) <= :to_date';
            $params['to_date'] = $toDate;
        }

        $stmt = $this->db->prepare(
            "SELECT blood_group,
                    COUNT(*) AS total_requests,
                    SUM(CASE WHEN status = 'Fulfilled' THEN 1 ELSE 0 END) AS fulfilled_requests
             FROM blood_requests
             {$where}
             GROUP BY blood_group"
        );
        $stmt->execute($params);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[$row['blood_group']] = [
                'total' => (int)$row['total_requests'],
                'fulfilled' => (int)$row['fulfilled_requests'],
            ];
        }
        return $map;
    }

    public function statsByArea(string $fromDate = '', string $toDate = ''): array
    {
        $where = 'WHERE 1=1';
        $params = [];
        if ($fromDate !== '') {
            $where .= ' AND DATE(created_at) >= :from_date';
            $params['from_date'] = $fromDate;
        }
        if ($toDate !== '') {
            $where .= ' AND DATE(created_at) <= :to_date';
            $params['to_date'] = $toDate;
        }

        $stmt = $this->db->prepare(
            "SELECT area,
                    COUNT(*) AS total_requests,
                    SUM(CASE WHEN status = 'Fulfilled' THEN 1 ELSE 0 END) AS fulfilled_requests
             FROM blood_requests
             {$where}
             GROUP BY area
             ORDER BY total_requests DESC, area ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
