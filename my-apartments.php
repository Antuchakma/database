<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Apartment.php';

$auth = Auth::getInstance();
$auth->requireRole('owner');

$apartment = new Apartment();
$apartments = $apartment->search(['owner_id' => $_SESSION['user_id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Apartments - Bhalo-Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>My Apartments</h1>
            <a href="add-apartment.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add New Apartment
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php
                    $message = '';
                    switch ($_GET['success']) {
                        case 'created':
                            $message = 'Apartment has been successfully created.';
                            break;
                        case 'updated':
                            $message = 'Apartment has been successfully updated.';
                            break;
                        case 'deleted':
                            $message = 'Apartment has been successfully deleted.';
                            break;
                    }
                    echo $message;
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($apartments['apartments'] as $apt): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="apartment-gallery">
                            <img src="<?php echo $apt['primary_image'] ?? 'assets/images/default-apartment.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($apt['title']); ?>"
                                 class="card-img-top">
                            <span class="badge bg-<?php 
                                echo $apt['status'] === 'available' ? 'success' : 
                                    ($apt['status'] === 'booked' ? 'warning' : 'secondary');
                            ?> position-absolute top-0 start-0 m-2">
                                <?php echo ucfirst($apt['status']); ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($apt['title']); ?></h5>
                            <p class="card-text text-truncate-2"><?php echo htmlspecialchars($apt['description']); ?></p>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="h5 mb-0 text-primary">৳<?php echo number_format($apt['rent']); ?>/month</span>
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i>
                                    <?php echo htmlspecialchars($apt['location']); ?>
                                </small>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="edit-apartment.php?id=<?php echo $apt['apartment_id']; ?>" 
                                   class="btn btn-outline-primary btn-sm flex-grow-1">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <button type="button" 
                                        class="btn btn-outline-danger btn-sm flex-grow-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal<?php echo $apt['apartment_id']; ?>">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Delete Confirmation Modal -->
                <div class="modal fade" id="deleteModal<?php echo $apt['apartment_id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Confirm Delete</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                Are you sure you want to delete "<?php echo htmlspecialchars($apt['title']); ?>"?
                                This action cannot be undone.
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <form action="delete-apartment.php" method="POST" class="d-inline">
                                    <input type="hidden" name="apartment_id" value="<?php echo $apt['apartment_id']; ?>">
                                    <button type="submit" class="btn btn-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($apartments['apartments'])): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        You haven't added any apartments yet.
                        <a href="add-apartment.php" class="alert-link">Add your first apartment</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>