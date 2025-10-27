<?php
class Apartment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function create($data, $images) {
        try {
            $this->db->getConnection()->beginTransaction();

            $apartmentId = $this->db->insert(
                "INSERT INTO apartments (owner_id, title, description, rent, location, bedrooms, bathrooms, available_from) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $data['owner_id'],
                    $data['title'],
                    $data['description'],
                    $data['rent'],
                    $data['location'],
                    $data['bedrooms'],
                    $data['bathrooms'],
                    $data['available_from']
                ]
            );

            // Handle image uploads
            if (!empty($images['name'][0])) {
                $uploadDir = UPLOAD_PATH . '/apartments/' . $apartmentId . '/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                for ($i = 0; $i < count($images['name']); $i++) {
                    $extension = pathinfo($images['name'][$i], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $extension;
                    $targetPath = $uploadDir . $filename;

                    if (move_uploaded_file($images['tmp_name'][$i], $targetPath)) {
                        $this->db->insert(
                            "INSERT INTO apartment_images (apartment_id, image_path, is_primary) VALUES (?, ?, ?)",
                            [$apartmentId, 'uploads/apartments/' . $apartmentId . '/' . $filename, $i === 0]
                        );
                    }
                }
            }

            $this->db->getConnection()->commit();
            return $apartmentId;
        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            throw $e;
        }
    }

    public function update($apartmentId, $data, $images = null) {
        try {
            $this->db->getConnection()->beginTransaction();

            $this->db->query(
                "UPDATE apartments 
                 SET title = ?, description = ?, rent = ?, location = ?, 
                     bedrooms = ?, bathrooms = ?, available_from = ?, status = ?
                 WHERE apartment_id = ?",
                [
                    $data['title'],
                    $data['description'],
                    $data['rent'],
                    $data['location'],
                    $data['bedrooms'],
                    $data['bathrooms'],
                    $data['available_from'],
                    $data['status'],
                    $apartmentId
                ]
            );

            // Handle new image uploads
            if ($images && !empty($images['name'][0])) {
                $uploadDir = UPLOAD_PATH . '/apartments/' . $apartmentId . '/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                for ($i = 0; $i < count($images['name']); $i++) {
                    $extension = pathinfo($images['name'][$i], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $extension;
                    $targetPath = $uploadDir . $filename;

                    if (move_uploaded_file($images['tmp_name'][$i], $targetPath)) {
                        $this->db->insert(
                            "INSERT INTO apartment_images (apartment_id, image_path, is_primary) VALUES (?, ?, ?)",
                            [$apartmentId, 'uploads/apartments/' . $apartmentId . '/' . $filename, false]
                        );
                    }
                }
            }

            $this->db->getConnection()->commit();
            return true;
        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            throw $e;
        }
    }

    public function delete($apartmentId) {
        try {
            $this->db->getConnection()->beginTransaction();

            // Get all image paths
            $images = $this->db->all(
                "SELECT image_path FROM apartment_images WHERE apartment_id = ?",
                [$apartmentId]
            );

            // Delete physical image files
            foreach ($images as $image) {
                $filepath = __DIR__ . '/../' . $image['image_path'];
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }

            // Delete the apartment directory
            $dirpath = UPLOAD_PATH . '/apartments/' . $apartmentId;
            if (is_dir($dirpath)) {
                rmdir($dirpath);
            }

            // Delete from database (cascade will handle related records)
            $this->db->query(
                "DELETE FROM apartments WHERE apartment_id = ?",
                [$apartmentId]
            );

            $this->db->getConnection()->commit();
            return true;
        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            throw $e;
        }
    }

    public function getById($apartmentId) {
        return $this->db->single(
            "SELECT 
                a.*,
                u.full_name as owner_name,
                u.email as owner_email,
                u.phone as owner_phone,
                (SELECT COUNT(*) FROM favorites WHERE apartment_id = a.apartment_id) as favorite_count,
                (SELECT AVG(rating) FROM reviews WHERE apartment_id = a.apartment_id) as avg_rating,
                (SELECT COUNT(*) FROM reviews WHERE apartment_id = a.apartment_id) as review_count
            FROM apartments a
            JOIN users u ON a.owner_id = u.user_id
            WHERE a.apartment_id = ?",
            [$apartmentId]
        );
    }

    public function getImages($apartmentId) {
        return $this->db->all(
            "SELECT * FROM apartment_images WHERE apartment_id = ? ORDER BY is_primary DESC",
            [$apartmentId]
        );
    }

    public function search($filters, $page = 1, $perPage = 12) {
        $params = [];
        $where = ["1 = 1"];

        if (!empty($filters['location'])) {
            $where[] = "location LIKE ?";
            $params[] = "%{$filters['location']}%";
        }

        if (!empty($filters['max_rent'])) {
            $where[] = "rent <= ?";
            $params[] = $filters['max_rent'];
        }

        if (!empty($filters['bedrooms'])) {
            $where[] = "bedrooms = ?";
            $params[] = $filters['bedrooms'];
        }

        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }

        $offset = ($page - 1) * $perPage;
        $params = array_merge($params, [(int)$perPage, (int)$offset]);

        $sql = "SELECT 
                    a.*,
                    u.full_name as owner_name,
                    (SELECT image_path FROM apartment_images WHERE apartment_id = a.apartment_id AND is_primary = 1 LIMIT 1) as primary_image,
                    (SELECT AVG(rating) FROM reviews WHERE apartment_id = a.apartment_id) as avg_rating
                FROM apartments a
                JOIN users u ON a.owner_id = u.user_id
                WHERE " . implode(" AND ", $where) . "
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?";

        return [
            'apartments' => $this->db->all($sql, $params),
            'total' => $this->getTotalCount($where, array_slice($params, 0, -2))
        ];
    }

    private function getTotalCount($where, $params) {
        $sql = "SELECT COUNT(*) as total FROM apartments WHERE " . implode(" AND ", $where);
        $result = $this->db->single($sql, $params);
        return $result['total'];
    }
}