<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Apartment.php';

$auth = Auth::getInstance();
$auth->requireLogin();

$apartment = new Apartment();

// Get filter parameters
$filters = [
    'location' => $_GET['location'] ?? '',
    'max_rent' => $_GET['max_rent'] ?? '',
    'bedrooms' => $_GET['bedrooms'] ?? '',
    'status' => 'available'
];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 12;

// Get apartments
$result = $apartment->search($filters, $page, $perPage);
$apartments = $result['apartments'];
$total = $result['total'];
$totalPages = ceil($total / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Apartments - Bhalo-Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <!-- Search Filters -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-4">
                        <label for="location" class="form-label">Location</label>
                        <input type="text" class="form-control" id="location" name="location" 
                               value="<?php echo htmlspecialchars($filters['location']); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="max_rent" class="form-label">Maximum Rent</label>
                        <input type="number" class="form-control" id="max_rent" name="max_rent"
                               value="<?php echo htmlspecialchars($filters['max_rent']); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="bedrooms" class="form-label">Bedrooms</label>
                        <select class="form-select" id="bedrooms" name="bedrooms">
                            <option value="">Any</option>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $filters['bedrooms'] == $i ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Results -->
        <div class="row">
            <!-- Apartments Grid -->
            <?php foreach ($apartments as $apt): ?>
                <div class="col-md-4 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="apartment-gallery">
                            <img src="<?php echo $apt['primary_image'] ?? 'assets/images/default-apartment.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($apt['title']); ?>"
                                 class="card-img-top">
                            <?php if ($auth->isLoggedIn()): ?>
                                <button class="btn btn-light btn-sm favorite-btn position-absolute top-0 end-0 m-2"
                                        data-apartment-id="<?php echo $apt['apartment_id']; ?>">
                                    <i class="bi bi-heart"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title text-truncate">
                                <?php echo htmlspecialchars($apt['title']); ?>
                            </h5>
                            <p class="card-text text-truncate-2">
                                <?php echo htmlspecialchars($apt['description']); ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="h5 mb-0 text-primary">৳<?php echo number_format($apt['rent']); ?></span>
                                <?php if ($apt['avg_rating']): ?>
                                    <span class="text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        <?php echo number_format($apt['avg_rating'], 1); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i>
                                    <?php echo htmlspecialchars($apt['location']); ?>
                                </small>
                                <a href="apartment.php?id=<?php echo $apt['apartment_id']; ?>" 
                                   class="btn btn-outline-primary btn-sm">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($apartments)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        No apartments found matching your criteria.
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($filters); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Favorite button functionality
        document.querySelectorAll('.favorite-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const apartmentId = this.dataset.apartmentId;
                fetch('api/toggle-favorite.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ apartment_id: apartmentId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const icon = this.querySelector('i');
                        icon.classList.toggle('bi-heart');
                        icon.classList.toggle('bi-heart-fill');
                        icon.classList.toggle('text-danger');
                    }
                });
            });
        });
    </script>
</body>
</html>