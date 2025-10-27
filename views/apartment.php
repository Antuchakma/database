<?php
require_once '../includes/auth.php';
require_once '../models/Apartment.php';
require_once '../models/Booking.php';
require_once '../models/Favorite.php';
require_once '../config/database.php';

// Get apartment ID from URL
$apartment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Initialize models
$apartment = new Apartment($db);
$booking = new Booking($db, $_SESSION['user_id']);
$favorite = new Favorite($db, $_SESSION['user_id']);

// Get apartment details
$details = $apartment->getApartment($apartment_id);

// Check if apartment is in user's favorites
$isFavorite = $favorite->isFavorite($apartment_id);
$favoriteCount = $favorite->getFavoriteCount($apartment_id);

// Check if apartment exists
if (!$details) {
    header('Location: /views/apartments.php');
    exit;
}

// Get apartment availability for next 30 days
$availability = [];
for ($i = 0; $i < 30; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    $availability[$date] = $booking->checkAvailability($apartment_id, $date);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($details['title']); ?> - Bhalo Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <!-- Apartment Images -->
            <div class="col-md-8">
                <div id="apartmentCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php foreach ($details['images'] as $index => $image): ?>
                            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" 
                                     class="d-block w-100" 
                                     alt="Apartment Image">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($details['images']) > 1): ?>
                        <button class="carousel-control-prev" type="button" data-bs-target="#apartmentCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#apartmentCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Apartment Details -->
            <div class="col-md-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h2 class="mb-0"><?php echo htmlspecialchars($details['title']); ?></h2>
                    <?php if ($details['owner_id'] !== $_SESSION['user_id']): ?>
                        <button class="btn <?php echo $isFavorite ? 'btn-danger' : 'btn-outline-danger'; ?>" 
                                onclick="toggleFavorite(<?php echo $apartment_id; ?>, this)"
                                title="<?php echo $isFavorite ? 'Remove from favorites' : 'Add to favorites'; ?>">
                            <i class="bi bi-heart<?php echo $isFavorite ? '-fill' : ''; ?>"></i>
                            <span class="ms-1"><?php echo $favoriteCount; ?></span>
                        </button>
                    <?php endif; ?>
                </div>
                <p class="h5 text-primary mb-3">৳<?php echo number_format($details['rent']); ?> / month</p>
                
                <div class="mb-4">
                    <h5>Location</h5>
                    <p><?php echo htmlspecialchars($details['location']); ?></p>
                </div>

                <div class="mb-4">
                    <h5>Details</h5>
                    <div class="d-flex gap-4">
                        <div>
                            <i class="bi bi-door-closed"></i>
                            <?php echo $details['bedrooms']; ?> Bedrooms
                        </div>
                        <div>
                            <i class="bi bi-droplet"></i>
                            <?php echo $details['bathrooms']; ?> Bathrooms
                        </div>
                    </div>
                </div>

                <?php if ($details['owner_id'] !== $_SESSION['user_id']): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Book this Apartment</h5>
                            <form id="bookingForm" onsubmit="submitBooking(event)">
                                <div class="mb-3">
                                    <label for="moveInDate" class="form-label">Move-in Date</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="moveInDate" 
                                           name="moveInDate" 
                                           required>
                                </div>
                                <button type="submit" 
                                        class="btn btn-primary w-100" 
                                        <?php echo $details['status'] !== 'available' ? 'disabled' : ''; ?>>
                                    Request Booking
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Owner Information</h5>
                        <p class="mb-1">
                            <strong>Name:</strong> 
                            <?php echo htmlspecialchars($details['owner_name']); ?>
                        </p>
                        <p class="mb-1">
                            <strong>Phone:</strong> 
                            <?php echo htmlspecialchars($details['owner_phone']); ?>
                        </p>
                        <p class="mb-0">
                            <strong>Email:</strong> 
                            <?php echo htmlspecialchars($details['owner_email']); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Description -->
        <div class="row mt-5">
            <div class="col-12">
                <h4>Description</h4>
                <p><?php echo nl2br(htmlspecialchars($details['description'])); ?></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Handle favorite toggle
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
                    
                    // Update count
                    const countSpan = button.querySelector('span');
                    const currentCount = parseInt(countSpan.textContent);
                    countSpan.textContent = isFavorite ? currentCount - 1 : currentCount + 1;
                    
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
        // Initialize date picker
        const availableDates = <?php echo json_encode($availability); ?>;
        flatpickr("#moveInDate", {
            minDate: "today",
            disable: Object.entries(availableDates)
                .filter(([date, status]) => !status.is_available)
                .map(([date]) => date),
            dateFormat: "Y-m-d"
        });

        // Handle booking submission
        function submitBooking(event) {
            event.preventDefault();
            
            const moveInDate = document.getElementById('moveInDate').value;
            
            if (!moveInDate) {
                alert('Please select a move-in date');
                return;
            }

            fetch('/api/create-booking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    apartment_id: <?php echo $apartment_id; ?>,
                    move_in_date: moveInDate
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Booking request sent successfully!');
                    window.location.href = '/views/bookings.php';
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