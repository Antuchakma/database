<?php
require_once '../includes/auth.php';
require_once '../models/Apartment.php';
require_once '../models/Favorite.php';
require_once '../config/database.php';

// Initialize models
$apartment = new Apartment($db);
$favorite = new Favorite($db, $_SESSION['user_id']);

// Get filter parameters
$location = isset($_GET['location']) ? $_GET['location'] : '';
$min_rent = isset($_GET['min_rent']) ? (float)$_GET['min_rent'] : 0;
$max_rent = isset($_GET['max_rent']) ? (float)$_GET['max_rent'] : PHP_FLOAT_MAX;
$bedrooms = isset($_GET['bedrooms']) ? (int)$_GET['bedrooms'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Get apartments
$apartments = $apartment->searchApartments($location, $min_rent, $max_rent, $bedrooms, $sort);

// Get favorite status for each apartment
$favorites = array();
foreach ($apartments as $apt) {
    $favorites[$apt['apartment_id']] = $favorite->isFavorite($apt['apartment_id']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Apartments - Bhalo Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <!-- Filter Form -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?php echo htmlspecialchars($location); ?>" 
                                       placeholder="Enter location">
                            </div>
                            <div class="col-md-2">
                                <label for="min_rent" class="form-label">Min Rent</label>
                                <input type="number" class="form-control" id="min_rent" name="min_rent" 
                                       value="<?php echo $min_rent ?: ''; ?>" 
                                       placeholder="Min ৳">
                            </div>
                            <div class="col-md-2">
                                <label for="max_rent" class="form-label">Max Rent</label>
                                <input type="number" class="form-control" id="max_rent" name="max_rent" 
                                       value="<?php echo $max_rent !== PHP_FLOAT_MAX ? $max_rent : ''; ?>" 
                                       placeholder="Max ৳">
                            </div>
                            <div class="col-md-2">
                                <label for="bedrooms" class="form-label">Bedrooms</label>
                                <select class="form-select" id="bedrooms" name="bedrooms">
                                    <option value="0" <?php echo $bedrooms === 0 ? 'selected' : ''; ?>>Any</option>
                                    <option value="1" <?php echo $bedrooms === 1 ? 'selected' : ''; ?>>1</option>
                                    <option value="2" <?php echo $bedrooms === 2 ? 'selected' : ''; ?>>2</option>
                                    <option value="3" <?php echo $bedrooms === 3 ? 'selected' : ''; ?>>3+</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="sort" class="form-label">Sort By</label>
                                <select class="form-select" id="sort" name="sort">
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price (Low to High)</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price (High to Low)</option>
                                </select>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Apartments Grid -->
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
                            <?php if ($apartment['owner_id'] !== $_SESSION['user_id']): ?>
                                <button class="btn <?php echo $favorites[$apartment['apartment_id']] ? 'btn-danger' : 'btn-outline-danger'; ?> position-absolute top-0 end-0 m-2"
                                        onclick="toggleFavorite(<?php echo $apartment['apartment_id']; ?>, this)"
                                        title="<?php echo $favorites[$apartment['apartment_id']] ? 'Remove from favorites' : 'Add to favorites'; ?>">
                                    <i class="bi bi-heart<?php echo $favorites[$apartment['apartment_id']] ? '-fill' : ''; ?>"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-body">
                            <h5 class="card-title mb-1">
                                <a href="/views/apartment.php?id=<?php echo $apartment['apartment_id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($apartment['title']); ?>
                                </a>
                            </h5>
                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($apartment['location']); ?></p>
                            <p class="h5 text-primary mb-3">৳<?php echo number_format($apartment['rent']); ?> / month</p>
                            
                            <div class="d-flex gap-3 text-muted small mb-3">
                                <span><i class="bi bi-door-closed"></i> <?php echo $apartment['bedrooms']; ?> Beds</span>
                                <span><i class="bi bi-droplet"></i> <?php echo $apartment['bathrooms']; ?> Baths</span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Added <?php echo date('M j, Y', strtotime($apartment['created_at'])); ?>
                                </small>
                                <span class="badge bg-<?php echo $apartment['status'] === 'available' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($apartment['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($apartments)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        No apartments found matching your criteria.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleFavorite(apartmentId, button) {
            const isFavorite = button.classList.contains('btn-danger');
            const endpoint = isFavorite ? '/api/remove-favorite.php' : '/api/add-favorite.php';

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    apartment_id: apartmentId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Toggle button appearance
                    button.classList.toggle('btn-danger');
                    button.classList.toggle('btn-outline-danger');
                    
                    // Toggle heart icon
                    const icon = button.querySelector('.bi');
                    icon.classList.toggle('bi-heart');
                    icon.classList.toggle('bi-heart-fill');
                    
                    // Update tooltip
                    button.title = isFavorite ? 'Add to favorites' : 'Remove from favorites';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>