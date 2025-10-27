<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Apartment.php';

$auth = Auth::getInstance();
$auth->requireRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['apartment_id'])) {
    header('Location: my-apartments.php');
    exit();
}

try {
    $apartment = new Apartment();
    $apartmentId = $_POST['apartment_id'];
    
    // Verify ownership
    $apt = $apartment->getById($apartmentId);
    if (!$apt || $apt['owner_id'] != $_SESSION['user_id']) {
        throw new Exception("Unauthorized access");
    }

    $apartment->delete($apartmentId);
    header('Location: my-apartments.php?success=deleted');
} catch (Exception $e) {
    header('Location: my-apartments.php?error=' . urlencode($e->getMessage()));
}
exit();