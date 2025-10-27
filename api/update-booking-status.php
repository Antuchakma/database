<?php
require_once '../includes/auth.php';
require_once '../models/Booking.php';
require_once '../config/database.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['booking_id']) || !isset($data['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate status
$allowed_statuses = ['confirmed', 'cancelled', 'completed'];
if (!in_array($data['status'], $allowed_statuses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

// Initialize booking model
$booking = new Booking($db, $_SESSION['user_id']);

// Update booking status
$result = $booking->updateBookingStatus($data['booking_id'], $data['status']);

// Return response
echo json_encode($result);