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

if (!isset($data['apartment_id']) || !isset($data['move_in_date'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate date
if (strtotime($data['move_in_date']) < strtotime('today')) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid move-in date']);
    exit;
}

// Initialize booking model
$booking = new Booking($db, $_SESSION['user_id']);

// Create booking
$result = $booking->createBooking($data['apartment_id'], $data['move_in_date']);

// Return response
echo json_encode($result);