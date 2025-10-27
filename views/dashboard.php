<?php
require_once '../includes/auth.php';
require_once '../models/Apartment.php';
require_once '../config/database.php';

// Get user data
$auth = Auth::getInstance();
$currentUser = $auth->getCurrentUser();

// Initialize apartment model
$apartment = new Apartment($db);

// Get user's apartments or featured apartments based on user type
if ($currentUser['user_type'] === 'owner') {
    $apartments = $apartment->getByOwnerId($currentUser['user_id']);
    $pageTitle = "My Properties";
} else {
    // For students, show favorite and recent apartments
    $apartments = $apartment->getFeatured();
    $pageTitle = "Dashboard";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Bhalo Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><?php echo $pageTitle; ?></h2>
            <?php if ($currentUser['user_type'] === 'owner'): ?>
                <a href="/views/add-apartment.php" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Add Property
                </a>
            <?php endif; ?>
        </div>

        <?php if ($currentUser['user_type'] === 'owner'): ?>
            <div class="row g-4">
                <?php foreach ($apartments as $apartment): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="position-relative">
                                <?php if ($apartment['primary_image']): ?>
                                    <img src="<?php echo htmlspecialchars($apartment['primary_image']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($apartment['title']); ?>"
                                         style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center" 
                                         style="height: 200px;">
                                        <i class="bi bi-house-door fs-1"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="badge bg-<?php echo $apartment['status'] === 'available' ? 'success' : 'warning'; ?> position-absolute top-0 end-0 m-2">
                                    <?php echo ucfirst($apartment['status']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($apartment['title']); ?></h5>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($apartment['location']); ?>
                                </p>
                                <p class="h5 text-primary mb-3">৳<?php echo number_format($apartment['rent']); ?> / month</p>
                                <div class="d-flex gap-3 text-muted small mb-3">
                                    <span><i class="bi bi-door-closed"></i> <?php echo $apartment['bedrooms']; ?> Beds</span>
                                    <span><i class="bi bi-droplet"></i> <?php echo $apartment['bathrooms']; ?> Baths</span>
                                </div>
                                <div class="mt-3">
                                    <a href="/views/apartment.php?id=<?php echo $apartment['apartment_id']; ?>" class="btn btn-outline-primary btn-sm me-2">
                                        View Details
                                    </a>
                                    <a href="/views/edit-apartment.php?id=<?php echo $apartment['apartment_id']; ?>" class="btn btn-outline-secondary btn-sm">
                                        Edit
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($apartments)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            You haven't listed any properties yet.
                            <a href="/views/add-apartment.php" class="alert-link">Add your first property</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Student Dashboard -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Recently Added Apartments</h5>
                            <div class="row g-4">
                                <?php foreach ($apartments as $apartment): ?>
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="position-relative">
                                                <?php if ($apartment['primary_image']): ?>
                                                    <img src="<?php echo htmlspecialchars($apartment['primary_image']); ?>" 
                                                         class="card-img-top" 
                                                         alt="<?php echo htmlspecialchars($apartment['title']); ?>"
                                                         style="height: 150px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                         style="height: 150px;">
                                                        <i class="bi bi-house-door fs-1"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($apartment['title']); ?></h6>
                                                <p class="text-muted small mb-2">৳<?php echo number_format($apartment['rent']); ?> / month</p>
                                                <a href="/views/apartment.php?id=<?php echo $apartment['apartment_id']; ?>" class="btn btn-outline-primary btn-sm">
                                                    View Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <!-- Quick Links -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Quick Links</h5>
                            <div class="list-group">
                                <a href="/views/profile.php" class="list-group-item list-group-item-action">
                                    <i class="bi bi-person me-2"></i> Update Profile
                                </a>
                                <a href="/views/favorites.php" class="list-group-item list-group-item-action">
                                    <i class="bi bi-heart me-2"></i> My Favorites
                                </a>
                                <a href="/views/bookings.php" class="list-group-item list-group-item-action">
                                    <i class="bi bi-calendar-check me-2"></i> My Bookings
                                </a>
                                <a href="/views/messages.php" class="list-group-item list-group-item-action">
                                    <i class="bi bi-envelope me-2"></i> Messages
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Recent Activity</h5>
                            <div class="list-group list-group-flush">
                                <!-- Add recent activities here -->
                                <div class="text-center text-muted py-3">
                                    <i class="bi bi-activity"></i>
                                    No recent activity
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>