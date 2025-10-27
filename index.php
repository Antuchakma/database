<?php
// Bootstrap the application
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/Auth.php';

session_start();

$auth = Auth::getInstance();
$db = Database::getInstance();

// Fetch featured apartments
$featuredApartments = $db->all("
    SELECT 
        a.*,
        u.full_name as owner_name,
        (SELECT image_path FROM apartment_images WHERE apartment_id = a.apartment_id AND is_primary = 1 LIMIT 1) as primary_image,
        (SELECT AVG(rating) FROM reviews WHERE apartment_id = a.apartment_id) as avg_rating
    FROM apartments a
    JOIN users u ON a.owner_id = u.user_id
    WHERE a.status = 'available'
    ORDER BY a.created_at DESC
    LIMIT 6
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bhalo-Basha - Find Your Perfect Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="/bhalobasha/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <div class="bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-4 fw-bold">Find Your Perfect Home Near KUET</h1>
                    <p class="lead">Browse apartments, connect with roommates, and make your campus life easier.</p>
                    <div class="mt-4">
                        <a href="/bhalobasha/views/apartments.php" class="btn btn-light btn-lg me-2">Browse Apartments</a>
                        <a href="/bhalobasha/views/roommates.php" class="btn btn-outline-light btn-lg">Find Roommates</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <img src="assets/images/hero-image.png" alt="Apartment illustration" class="img-fluid">
                </div>
            </div>
        </div>
    </div>

    <!-- Search Section -->
    <div class="container mt-n5">
        <div class="card shadow-lg">
            <div class="card-body">
                <form action="/bhalobasha/views/apartments.php" method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="location" class="form-label">Location</label>
                        <input type="text" class="form-control" id="location" name="location" placeholder="Near KUET">
                    </div>
                    <div class="col-md-3">
                        <label for="price" class="form-label">Max Rent</label>
                        <input type="number" class="form-control" id="price" name="max_rent" placeholder="৳">
                    </div>
                    <div class="col-md-3">
                        <label for="rooms" class="form-label">Bedrooms</label>
                        <select class="form-select" id="rooms" name="bedrooms">
                            <option value="">Any</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3+</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Featured Apartments -->
    <section class="py-5">
        <div class="container">
            <h2 class="mb-4">Featured Apartments</h2>
            <div class="row">
                <?php foreach ($featuredApartments as $apartment): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="apartment-gallery">
                                <img src="<?php echo $apartment['primary_image'] ?? '/bhalobasha/assets/images/default-apartment.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($apartment['title']); ?>"
                                     class="card-img-top">
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($apartment['title']); ?></h5>
                                <p class="card-text text-truncate-2"><?php echo htmlspecialchars($apartment['description']); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 mb-0">৳<?php echo number_format($apartment['rent']); ?>/month</span>
                                    <?php if ($apartment['avg_rating']): ?>
                                        <span class="text-warning">
                                            <i class="bi bi-star-fill"></i>
                                            <?php echo number_format($apartment['avg_rating'], 1); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="bi bi-geo-alt"></i>
                                        <?php echo htmlspecialchars($apartment['location']); ?>
                                    </small>
                                    <a href="/bhalobasha/views/apartment.php?id=<?php echo $apartment['apartment_id']; ?>" 
                                       class="btn btn-outline-primary btn-sm">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="/bhalobasha/views/apartments.php" class="btn btn-outline-primary">View All Apartments</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="bg-light py-5">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Bhalo-Basha?</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="text-center">
                        <i class="bi bi-house-heart display-4 text-primary mb-3"></i>
                        <h3>Verified Listings</h3>
                        <p>All apartments are verified by our team to ensure quality and authenticity.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <i class="bi bi-people display-4 text-primary mb-3"></i>
                        <h3>Smart Roommate Matching</h3>
                        <p>Find compatible roommates based on lifestyle, habits, and preferences.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <i class="bi bi-shield-check display-4 text-primary mb-3"></i>
                        <h3>Secure Booking</h3>
                        <p>Safe and secure booking process with verified property owners.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>