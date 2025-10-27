<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Roommate.php';

$auth = Auth::getInstance();
$auth->requireLogin();

$roommate = new Roommate();

// Get filter parameters
$filters = [
    'gender' => $_GET['gender'] ?? '',
    'budget_min' => $_GET['budget_min'] ?? '',
    'budget_max' => $_GET['budget_max'] ?? '',
    'location' => $_GET['location'] ?? '',
    'smoking_preference' => $_GET['smoking_preference'] ?? '',
    'pet_preference' => $_GET['pet_preference'] ?? ''
];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 12;

// Get roommate profiles
$result = $roommate->search($filters, $page, $perPage);
$profiles = $result['profiles'];
$total = $result['total'];
$totalPages = ceil($total / $perPage);

// Get compatibility matches if user has a profile
$matches = [];
if ($auth->getCurrentUser()['user_type'] === 'student' && $roommate->hasProfile($_SESSION['user_id'])) {
    try {
        $matches = $roommate->findMatches($_SESSION['user_id']);
    } catch (Exception $e) {
        // Handle error silently
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Roommates - Bhalo-Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <?php if ($auth->getCurrentUser()['user_type'] === 'student'): ?>
            <?php if (!$roommate->hasProfile($_SESSION['user_id'])): ?>
                <div class="alert alert-info">
                    <h4 class="alert-heading">Create Your Roommate Profile</h4>
                    <p>Create your profile to find compatible roommates and let others find you!</p>
                    <hr>
                    <a href="create-roommate-profile.php" class="btn btn-primary">Create Profile</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Search Filters -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-4">
                        <label for="location" class="form-label">Preferred Location</label>
                        <input type="text" class="form-control" id="location" name="location" 
                               value="<?php echo htmlspecialchars($filters['location']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="gender" class="form-label">Gender</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="">Any</option>
                            <option value="male" <?php echo $filters['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo $filters['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo $filters['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="budget_max" class="form-label">Maximum Budget</label>
                        <input type="number" class="form-control" id="budget_max" name="budget_max"
                               value="<?php echo htmlspecialchars($filters['budget_max']); ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="roommates.php" class="btn btn-outline-secondary">Clear Filters</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($matches)): ?>
            <!-- Compatibility Matches -->
            <h3 class="mb-4">Your Best Matches</h3>
            <div class="row">
                <?php foreach ($matches as $match): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <div class="avatar-circle">
                                            <?php echo strtoupper(substr($match['full_name'], 0, 1)); ?>
                                        </div>
                                    </div>
                                    <div class="ms-3">
                                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($match['full_name']); ?></h5>
                                        <div class="text-success">
                                            <i class="bi bi-star-fill"></i>
                                            <?php echo $match['compatibility_score']; ?>% Match
                                        </div>
                                    </div>
                                </div>

                                <p class="card-text">
                                    <i class="bi bi-geo-alt text-muted"></i>
                                    <?php echo htmlspecialchars($match['preferred_location']); ?>
                                </p>
                                <p class="card-text">
                                    <i class="bi bi-currency-dollar text-muted"></i>
                                    Budget: ৳<?php echo number_format($match['budget_min']); ?> - 
                                    ৳<?php echo number_format($match['budget_max']); ?>
                                </p>

                                <div class="d-flex gap-2">
                                    <a href="view-profile.php?id=<?php echo $match['user_id']; ?>" 
                                       class="btn btn-outline-primary btn-sm flex-grow-1">View Profile</a>
                                    <a href="messages.php?user=<?php echo $match['user_id']; ?>" 
                                       class="btn btn-primary btn-sm flex-grow-1">Message</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- All Profiles -->
        <h3 class="mb-4">All Roommate Profiles</h3>
        <div class="row">
            <?php foreach ($profiles as $profile): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <div class="avatar-circle">
                                        <?php echo strtoupper(substr($profile['full_name'], 0, 1)); ?>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($profile['full_name']); ?></h5>
                                    <small class="text-muted"><?php echo ucfirst($profile['gender']); ?></small>
                                </div>
                            </div>

                            <p class="card-text">
                                <i class="bi bi-geo-alt text-muted"></i>
                                <?php echo htmlspecialchars($profile['preferred_location']); ?>
                            </p>
                            <p class="card-text">
                                <i class="bi bi-currency-dollar text-muted"></i>
                                Budget: ৳<?php echo number_format($profile['budget_min']); ?> - 
                                ৳<?php echo number_format($profile['budget_max']); ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-<?php echo $profile['smoking_preference'] === 'no' ? 'danger' : 'success'; ?>">
                                        <?php echo $profile['smoking_preference'] === 'no' ? 'No Smoking' : 'Smoking OK'; ?>
                                    </span>
                                    <span class="badge bg-<?php echo $profile['pet_preference'] === 'no' ? 'danger' : 'success'; ?>">
                                        <?php echo $profile['pet_preference'] === 'no' ? 'No Pets' : 'Pets OK'; ?>
                                    </span>
                                </div>
                            </div>

                            <hr>

                            <div class="d-flex gap-2">
                                <a href="view-profile.php?id=<?php echo $profile['user_id']; ?>" 
                                   class="btn btn-outline-primary btn-sm flex-grow-1">View Profile</a>
                                <a href="messages.php?user=<?php echo $profile['user_id']; ?>" 
                                   class="btn btn-primary btn-sm flex-grow-1">Message</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($profiles)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        No roommate profiles found matching your criteria.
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
</body>
</html>