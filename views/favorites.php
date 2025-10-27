<?php
require_once '../includes/auth.php';
require_once '../models/Favorite.php';
require_once '../config/database.php';

// Initialize favorite model
$favorite = new Favorite($db, $_SESSION['user_id']);

// Get user's favorites
$favorites = $favorite->getFavorites();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - Bhalo Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <h2 class="mb-4">My Favorites</h2>

        <div class="row g-4">
            <?php foreach ($favorites as $apartment): ?>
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
                            <button class="btn btn-danger position-absolute top-0 end-0 m-2"
                                    onclick="removeFromFavorites(<?php echo $apartment['apartment_id']; ?>, this)">
                                <i class="bi bi-heart-fill"></i>
                            </button>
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
                                    Added <?php echo date('M j, Y', strtotime($apartment['favorited_at'])); ?>
                                </small>
                                <span class="badge bg-<?php echo $apartment['status'] === 'available' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($apartment['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($favorites)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        You haven't added any apartments to your favorites yet.
                        <a href="/views/apartments.php" class="alert-link">Browse apartments</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function removeFromFavorites(apartmentId, button) {
            if (!confirm('Are you sure you want to remove this apartment from favorites?')) {
                return;
            }

            fetch('/api/remove-favorite.php', {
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
                    // Remove the card from the UI
                    button.closest('.col-md-6').remove();
                    
                    // Check if there are no more favorites
                    const favorites = document.querySelectorAll('.card');
                    if (favorites.length === 0) {
                        location.reload(); // Reload to show the empty state
                    }
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }
    </script>
</body>
</html>