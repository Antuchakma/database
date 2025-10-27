<?php
class Favorite {
    private $db;
    private $user_id;

    public function __construct($db, $user_id = null) {
        $this->db = $db;
        $this->user_id = $user_id;
    }

    /**
     * Add an apartment to favorites
     */
    public function addFavorite($apartment_id) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO favorites (user_id, apartment_id)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$this->user_id, $apartment_id]);
            return [
                'success' => true,
                'message' => 'Added to favorites'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error adding to favorites'
            ];
        }
    }

    /**
     * Remove an apartment from favorites
     */
    public function removeFavorite($apartment_id) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM favorites 
                WHERE user_id = ? AND apartment_id = ?
            ");
            $stmt->execute([$this->user_id, $apartment_id]);
            return [
                'success' => true,
                'message' => 'Removed from favorites'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error removing from favorites'
            ];
        }
    }

    /**
     * Check if an apartment is in user's favorites
     */
    public function isFavorite($apartment_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM favorites 
                WHERE user_id = ? AND apartment_id = ?
            ");
            $stmt->execute([$this->user_id, $apartment_id]);
            $result = $stmt->fetch();
            return (bool)$result['count'];
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Get all favorite apartments for the user
     */
    public function getFavorites() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    a.*,
                    u.full_name as owner_name,
                    u.phone as owner_phone,
                    u.email as owner_email,
                    (
                        SELECT image_path 
                        FROM apartment_images 
                        WHERE apartment_id = a.apartment_id 
                        AND is_primary = true 
                        LIMIT 1
                    ) as primary_image,
                    f.created_at as favorited_at
                FROM favorites f
                JOIN apartments a ON f.apartment_id = a.apartment_id
                JOIN users u ON a.owner_id = u.user_id
                WHERE f.user_id = ?
                ORDER BY f.created_at DESC
            ");
            $stmt->execute([$this->user_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get favorite count for an apartment
     */
    public function getFavoriteCount($apartment_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM favorites 
                WHERE apartment_id = ?
            ");
            $stmt->execute([$apartment_id]);
            $result = $stmt->fetch();
            return (int)$result['count'];
        } catch (PDOException $e) {
            return 0;
        }
    }
}