<?php
class Roommate {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function createProfile($data) {
        try {
            return $this->db->insert(
                "INSERT INTO roommate_profiles (
                    user_id, gender, budget_min, budget_max, 
                    preferred_location, lifestyle_preferences,
                    study_habits, smoking_preference, pet_preference
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $data['user_id'],
                    $data['gender'],
                    $data['budget_min'],
                    $data['budget_max'],
                    $data['preferred_location'],
                    $data['lifestyle_preferences'],
                    $data['study_habits'],
                    $data['smoking_preference'],
                    $data['pet_preference']
                ]
            );
        } catch (Exception $e) {
            throw new Exception("Failed to create roommate profile: " . $e->getMessage());
        }
    }

    public function updateProfile($userId, $data) {
        try {
            return $this->db->query(
                "UPDATE roommate_profiles SET
                    gender = ?,
                    budget_min = ?,
                    budget_max = ?,
                    preferred_location = ?,
                    lifestyle_preferences = ?,
                    study_habits = ?,
                    smoking_preference = ?,
                    pet_preference = ?
                WHERE user_id = ?",
                [
                    $data['gender'],
                    $data['budget_min'],
                    $data['budget_max'],
                    $data['preferred_location'],
                    $data['lifestyle_preferences'],
                    $data['study_habits'],
                    $data['smoking_preference'],
                    $data['pet_preference'],
                    $userId
                ]
            );
        } catch (Exception $e) {
            throw new Exception("Failed to update roommate profile: " . $e->getMessage());
        }
    }

    public function getProfile($userId) {
        return $this->db->single(
            "SELECT rp.*, u.full_name, u.email, u.phone
            FROM roommate_profiles rp
            JOIN users u ON rp.user_id = u.user_id
            WHERE rp.user_id = ?",
            [$userId]
        );
    }

    public function hasProfile($userId) {
        $result = $this->db->single(
            "SELECT COUNT(*) as count FROM roommate_profiles WHERE user_id = ?",
            [$userId]
        );
        return $result['count'] > 0;
    }

    public function findMatches($userId, $limit = 10) {
        // Get user's profile
        $profile = $this->getProfile($userId);
        if (!$profile) {
            throw new Exception("Roommate profile not found");
        }

        // Call the stored procedure for roommate matching
        return $this->db->all(
            "CALL find_compatible_roommates(?, ?)",
            [$userId, ($profile['budget_max'] - $profile['budget_min']) * 0.2]
        );
    }

    public function search($filters, $page = 1, $perPage = 12) {
        $params = [];
        $where = ["1 = 1"];

        if (!empty($filters['gender'])) {
            $where[] = "rp.gender = ?";
            $params[] = $filters['gender'];
        }

        if (!empty($filters['budget_max'])) {
            $where[] = "rp.budget_min <= ?";
            $params[] = $filters['budget_max'];
        }

        if (!empty($filters['budget_min'])) {
            $where[] = "rp.budget_max >= ?";
            $params[] = $filters['budget_min'];
        }

        if (!empty($filters['location'])) {
            $where[] = "rp.preferred_location LIKE ?";
            $params[] = "%{$filters['location']}%";
        }

        if (!empty($filters['smoking_preference'])) {
            $where[] = "rp.smoking_preference = ?";
            $params[] = $filters['smoking_preference'];
        }

        if (!empty($filters['pet_preference'])) {
            $where[] = "rp.pet_preference = ?";
            $params[] = $filters['pet_preference'];
        }

        $offset = ($page - 1) * $perPage;
        $params = array_merge($params, [(int)$perPage, (int)$offset]);

        $sql = "SELECT 
                    rp.*,
                    u.full_name,
                    u.email,
                    u.phone
                FROM roommate_profiles rp
                JOIN users u ON rp.user_id = u.user_id
                WHERE " . implode(" AND ", $where) . "
                ORDER BY rp.created_at DESC
                LIMIT ? OFFSET ?";

        return [
            'profiles' => $this->db->all($sql, $params),
            'total' => $this->getTotalCount($where, array_slice($params, 0, -2))
        ];
    }

    private function getTotalCount($where, $params) {
        $sql = "SELECT COUNT(*) as total FROM roommate_profiles rp WHERE " . implode(" AND ", $where);
        $result = $this->db->single($sql, $params);
        return $result['total'];
    }
}