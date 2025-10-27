<?php
require_once '../includes/auth.php';
require_once '../models/Booking.php';
require_once '../config/database.php';

// Initialize booking model
$booking = new Booking($db, $_SESSION['user_id']);

// Get user type
$user_type = $_SESSION['user_type'];

// Get bookings based on user type
$bookings = $user_type === 'owner' ? $booking->getPropertyBookings() : $booking->getUserBookings();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Bhalo Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <h2 class="mb-4"><?php echo $user_type === 'owner' ? 'Property Bookings' : 'My Bookings'; ?></h2>

        <div class="row g-4">
            <?php foreach ($bookings as $booking): ?>
                <div class="col-12">
                    <div class="card booking-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="card-title mb-1"><?php echo htmlspecialchars($booking['apartment_title']); ?></h5>
                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($booking['location']); ?></p>
                                </div>
                                <span class="badge bg-<?php echo getStatusBadgeClass($booking['status']); ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <h6>Booking Details</h6>
                                    <p class="mb-1">
                                        <strong>Booking Date:</strong> 
                                        <?php echo date('F j, Y', strtotime($booking['booking_date'])); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Move-in Date:</strong> 
                                        <?php echo date('F j, Y', strtotime($booking['move_in_date'])); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Monthly Rent:</strong> 
                                        ৳<?php echo number_format($booking['rent']); ?>
                                    </p>
                                </div>

                                <div class="col-md-6">
                                    <h6><?php echo $user_type === 'owner' ? 'Tenant' : 'Owner'; ?> Contact</h6>
                                    <?php if ($user_type === 'owner'): ?>
                                        <p class="mb-1">
                                            <strong>Name:</strong> 
                                            <?php echo htmlspecialchars($booking['tenant_name']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <strong>Phone:</strong> 
                                            <?php echo htmlspecialchars($booking['tenant_phone']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <strong>Email:</strong> 
                                            <?php echo htmlspecialchars($booking['tenant_email']); ?>
                                        </p>
                                    <?php else: ?>
                                        <p class="mb-1">
                                            <strong>Name:</strong> 
                                            <?php echo htmlspecialchars($booking['owner_name']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <strong>Phone:</strong> 
                                            <?php echo htmlspecialchars($booking['owner_phone']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <strong>Email:</strong> 
                                            <?php echo htmlspecialchars($booking['owner_email']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($booking['status'] === 'pending'): ?>
                                <div class="mt-3">
                                    <?php if ($user_type === 'owner'): ?>
                                        <button class="btn btn-success btn-sm me-2" 
                                                onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'confirmed')">
                                            Confirm
                                        </button>
                                        <button class="btn btn-danger btn-sm" 
                                                onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'cancelled')">
                                            Reject
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-danger btn-sm" 
                                                onclick="updateBookingStatus(<?php echo $booking['booking_id']; ?>, 'cancelled')">
                                            Cancel Request
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($bookings)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        No bookings found.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function getStatusBadgeClass(status) {
            const classes = {
                'pending': 'warning',
                'confirmed': 'success',
                'cancelled': 'danger',
                'completed': 'info'
            };
            return classes[status] || 'secondary';
        }

        function updateBookingStatus(bookingId, newStatus) {
            if (!confirm('Are you sure you want to ' + newStatus + ' this booking?')) {
                return;
            }

            fetch('/api/update-booking-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    booking_id: bookingId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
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
</html><?php

function getStatusBadgeClass($status) {
    $classes = [
        'pending' => 'warning',
        'confirmed' => 'success',
        'cancelled' => 'danger',
        'completed' => 'info'
    ];
    return $classes[$status] ?? 'secondary';
}