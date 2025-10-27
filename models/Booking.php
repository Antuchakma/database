<?php
class Booking {
    private $db;
    private $current_user_id;

    public function __construct($db, $user_id = null) {
        $this->db = $db;
        $this->current_user_id = $user_id;
    }

    /**
     * Create a new booking request
     */
    public function createBooking($apartment_id, $move_in_date) {
        try {
            // Set current user for history tracking
            $this->db->query("SET @current_user_id = ?", [$this->current_user_id]);
            
            // Call the stored procedure
            $stmt = $this->db->prepare("CALL create_booking(?, ?, ?, @booking_id, @status)");
            $stmt->execute([$apartment_id, $this->current_user_id, $move_in_date]);
            
            // Get the output parameters
            $result = $this->db->query("SELECT @booking_id as booking_id, @status as status")->fetch();
            
            return [
                'success' => $result['status'] === 'success',
                'booking_id' => $result['booking_id'],
                'message' => $this->getStatusMessage($result['status'])
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error creating booking: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check apartment availability for a specific date
     */
    public function checkAvailability($apartment_id, $check_date) {
        try {
            $stmt = $this->db->prepare("CALL check_apartment_availability(?, ?)");
            $stmt->execute([$apartment_id, $check_date]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return [
                'is_available' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Update booking status
     */
    public function updateBookingStatus($booking_id, $new_status) {
        try {
            $this->db->query("SET @current_user_id = ?", [$this->current_user_id]);
            
            $stmt = $this->db->prepare("
                UPDATE bookings 
                SET status = ? 
                WHERE booking_id = ? AND (
                    ? IN (SELECT user_id FROM apartments WHERE apartment_id = bookings.apartment_id)
                    OR user_id = ?
                )
            ");
            
            $success = $stmt->execute([$new_status, $booking_id, $this->current_user_id, $this->current_user_id]);
            
            return [
                'success' => $success,
                'message' => $success ? 'Booking status updated successfully' : 'Failed to update booking status'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error updating booking: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get booking details
     */
    public function getBooking($booking_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    b.*,
                    a.title as apartment_title,
                    a.location,
                    a.rent,
                    u.full_name as tenant_name,
                    u.phone as tenant_phone,
                    u.email as tenant_email,
                    o.full_name as owner_name,
                    o.phone as owner_phone,
                    o.email as owner_email
                FROM bookings b
                JOIN apartments a ON b.apartment_id = a.apartment_id
                JOIN users u ON b.user_id = u.user_id
                JOIN users o ON a.owner_id = o.user_id
                WHERE b.booking_id = ? AND (
                    b.user_id = ? OR 
                    a.owner_id = ?
                )
            ");
            $stmt->execute([$booking_id, $this->current_user_id, $this->current_user_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Get user's bookings (as tenant)
     */
    public function getUserBookings() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    b.*,
                    a.title as apartment_title,
                    a.location,
                    a.rent,
                    u.full_name as owner_name,
                    u.phone as owner_phone,
                    u.email as owner_email
                FROM bookings b
                JOIN apartments a ON b.apartment_id = a.apartment_id
                JOIN users u ON a.owner_id = u.user_id
                WHERE b.user_id = ?
                ORDER BY b.created_at DESC
            ");
            $stmt->execute([$this->current_user_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get property bookings (as owner)
     */
    public function getPropertyBookings() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    b.*,
                    a.title as apartment_title,
                    a.location,
                    a.rent,
                    u.full_name as tenant_name,
                    u.phone as tenant_phone,
                    u.email as tenant_email
                FROM bookings b
                JOIN apartments a ON b.apartment_id = a.apartment_id
                JOIN users u ON b.user_id = u.user_id
                WHERE a.owner_id = ?
                ORDER BY b.created_at DESC
            ");
            $stmt->execute([$this->current_user_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get booking history
     */
    public function getBookingHistory($booking_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    bh.*,
                    u.full_name as changed_by_name
                FROM booking_history bh
                LEFT JOIN users u ON bh.changed_by = u.user_id
                WHERE bh.booking_id = ?
                ORDER BY bh.changed_at DESC
            ");
            $stmt->execute([$booking_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get human-readable status message
     */
    private function getStatusMessage($status) {
        $messages = [
            'success' => 'Booking request created successfully',
            'apartment_not_available' => 'This apartment is not available for the selected date',
            'error' => 'An error occurred while processing your request'
        ];
        return $messages[$status] ?? 'Unknown status';
    }
}