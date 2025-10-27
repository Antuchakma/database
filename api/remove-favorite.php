<?php
require_once '../includes/auth.php';
require_once '../models/Favorite.php';
require_once '../config/database.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['apartment_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing apartment_id']);
    exit;
}

// Initialize favorite model
$favorite = new Favorite($db, $_SESSION['user_id']);

// Remove from favorites
$result = $favorite->removeFavorite($data['apartment_id']);

// Return response
echo json_encode($result);