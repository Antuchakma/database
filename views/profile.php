<?php
require_once 'includes/auth.php';
require_once 'models/User.php';
require_once 'models/Roommate.php';
require_once 'config/database.php';

// Get user data
$user = new User($db);
$userData = $user->getById($_SESSION['user_id']);

// Get roommate profile if exists
$roommate = new Roommate($db);
$roommateProfile = $roommate->hasProfile($_SESSION['user_id']) 
    ? $roommate->getProfile($_SESSION['user_id']) 
    : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Bhalo Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <?php if ($userData['profile_picture']): ?>
                                <img src="<?php echo htmlspecialchars($userData['profile_picture']); ?>" 
                                     class="rounded-circle" 
                                     alt="Profile Picture"
                                     style="width: 150px; height: 150px; object-fit: cover;">
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto"
                                     style="width: 150px; height: 150px;">
                                    <i class="bi bi-person-fill" style="font-size: 4rem;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <h4 class="mb-0"><?php echo htmlspecialchars($userData['full_name']); ?></h4>
                        <p class="text-muted"><?php echo ucfirst($userData['user_type']); ?></p>
                        <button class="btn btn-outline-primary btn-sm" onclick="openProfilePictureUpload()">
                            Change Profile Picture
                        </button>
                        <form id="profilePictureForm" style="display: none;">
                            <input type="file" id="profilePicture" name="profile_picture" accept="image/*"
                                   onchange="uploadProfilePicture(this)">
                        </form>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="card-title">Contact Information</h5>
                        <p class="mb-2">
                            <strong>Email:</strong><br>
                            <?php echo htmlspecialchars($userData['email']); ?>
                        </p>
                        <p class="mb-2">
                            <strong>Phone:</strong><br>
                            <?php echo htmlspecialchars($userData['phone'] ?? 'Not provided'); ?>
                        </p>
                        <button class="btn btn-outline-primary btn-sm mt-2" 
                                data-bs-toggle="modal" 
                                data-bs-target="#editContactModal">
                            Edit Contact Info
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <?php if ($userData['user_type'] === 'student'): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="card-title mb-0">Roommate Profile</h5>
                                <button class="btn btn-primary btn-sm" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editRoommateProfileModal">
                                    <?php echo $roommateProfile ? 'Edit Profile' : 'Create Profile'; ?>
                                </button>
                            </div>

                            <?php if ($roommateProfile): ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <p class="mb-2">
                                            <strong>Gender:</strong><br>
                                            <?php echo ucfirst($roommateProfile['gender']); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2">
                                            <strong>Budget Range:</strong><br>
                                            ৳<?php echo number_format($roommateProfile['budget_min']); ?> - 
                                            ৳<?php echo number_format($roommateProfile['budget_max']); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2">
                                            <strong>Preferred Location:</strong><br>
                                            <?php echo htmlspecialchars($roommateProfile['preferred_location']); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2">
                                            <strong>Preferences:</strong><br>
                                            Smoking: <?php echo ucfirst(str_replace('_', ' ', $roommateProfile['smoking_preference'])); ?><br>
                                            Pets: <?php echo ucfirst($roommateProfile['pet_preference']); ?>
                                        </p>
                                    </div>
                                    <div class="col-12">
                                        <p class="mb-2">
                                            <strong>Lifestyle:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($roommateProfile['lifestyle_preferences'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-12">
                                        <p class="mb-0">
                                            <strong>Study Habits:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($roommateProfile['study_habits'])); ?>
                                        </p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-person-plus display-4 text-muted"></i>
                                    <p class="mt-3">Create your roommate profile to find compatible roommates!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="card-title mb-4">Account Settings</h5>
                        <button class="btn btn-outline-primary me-2" 
                                data-bs-toggle="modal" 
                                data-bs-target="#changePasswordModal">
                            Change Password
                        </button>
                        <button class="btn btn-outline-danger" 
                                onclick="confirmDeactivateAccount()">
                            Deactivate Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Contact Modal -->
    <div class="modal fade" id="editContactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Contact Information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="contactForm" onsubmit="updateContact(event)">
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>"
                                   pattern="[0-9]{11}" 
                                   title="Please enter a valid 11-digit phone number">
                        </div>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Change Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="passwordForm" onsubmit="changePassword(event)">
                        <div class="mb-3">
                            <label for="currentPassword" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="currentPassword" required>
                        </div>
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="newPassword" required
                                   pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$"
                                   title="Password must be at least 8 characters long and contain at least one letter and one number">
                        </div>
                        <div class="mb-3">
                            <label for="confirmPassword" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirmPassword" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Roommate Profile Modal -->
    <?php if ($userData['user_type'] === 'student'): ?>
        <div class="modal fade" id="editRoommateProfileModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <?php echo $roommateProfile ? 'Edit' : 'Create'; ?> Roommate Profile
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="roommateProfileForm" onsubmit="saveRoommateProfile(event)">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select class="form-select" id="gender" name="gender" required>
                                        <option value="">Select gender</option>
                                        <option value="male" <?php echo $roommateProfile && $roommateProfile['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo $roommateProfile && $roommateProfile['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo $roommateProfile && $roommateProfile['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="preferred_location" class="form-label">Preferred Location</label>
                                    <input type="text" class="form-control" id="preferred_location" name="preferred_location"
                                           value="<?php echo htmlspecialchars($roommateProfile['preferred_location'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="budget_min" class="form-label">Minimum Budget (৳)</label>
                                    <input type="number" class="form-control" id="budget_min" name="budget_min"
                                           value="<?php echo $roommateProfile['budget_min'] ?? ''; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="budget_max" class="form-label">Maximum Budget (৳)</label>
                                    <input type="number" class="form-control" id="budget_max" name="budget_max"
                                           value="<?php echo $roommateProfile['budget_max'] ?? ''; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="smoking_preference" class="form-label">Smoking Preference</label>
                                    <select class="form-select" id="smoking_preference" name="smoking_preference" required>
                                        <option value="">Select preference</option>
                                        <option value="yes" <?php echo $roommateProfile && $roommateProfile['smoking_preference'] === 'yes' ? 'selected' : ''; ?>>Allowed</option>
                                        <option value="no" <?php echo $roommateProfile && $roommateProfile['smoking_preference'] === 'no' ? 'selected' : ''; ?>>Not Allowed</option>
                                        <option value="outside_only" <?php echo $roommateProfile && $roommateProfile['smoking_preference'] === 'outside_only' ? 'selected' : ''; ?>>Outside Only</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="pet_preference" class="form-label">Pet Preference</label>
                                    <select class="form-select" id="pet_preference" name="pet_preference" required>
                                        <option value="">Select preference</option>
                                        <option value="yes" <?php echo $roommateProfile && $roommateProfile['pet_preference'] === 'yes' ? 'selected' : ''; ?>>Allowed</option>
                                        <option value="no" <?php echo $roommateProfile && $roommateProfile['pet_preference'] === 'no' ? 'selected' : ''; ?>>Not Allowed</option>
                                        <option value="negotiable" <?php echo $roommateProfile && $roommateProfile['pet_preference'] === 'negotiable' ? 'selected' : ''; ?>>Negotiable</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="lifestyle_preferences" class="form-label">Lifestyle Preferences</label>
                                    <textarea class="form-control" id="lifestyle_preferences" name="lifestyle_preferences" rows="3" required><?php echo htmlspecialchars($roommateProfile['lifestyle_preferences'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label for="study_habits" class="form-label">Study Habits</label>
                                    <textarea class="form-control" id="study_habits" name="study_habits" rows="3" required><?php echo htmlspecialchars($roommateProfile['study_habits'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-3">Save Profile</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Profile Picture Functions
        function openProfilePictureUpload() {
            document.getElementById('profilePicture').click();
        }

        function uploadProfilePicture(input) {
            if (input.files && input.files[0]) {
                const formData = new FormData();
                formData.append('profile_picture', input.files[0]);

                fetch('/api/update-profile-picture.php', {
                    method: 'POST',
                    body: formData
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
        }

        // Contact Information Update
        function updateContact(event) {
            event.preventDefault();
            const phone = document.getElementById('phone').value;

            fetch('/api/update-contact.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ phone })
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

        // Password Change
        function changePassword(event) {
            event.preventDefault();
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (newPassword !== confirmPassword) {
                alert('New passwords do not match');
                return;
            }

            fetch('/api/change-password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Password changed successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        // Account Deactivation
        function confirmDeactivateAccount() {
            if (confirm('Are you sure you want to deactivate your account? This action cannot be undone.')) {
                fetch('/api/deactivate-account.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = '/logout.php';
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }

        <?php if ($userData['user_type'] === 'student'): ?>
        // Roommate Profile
        function saveRoommateProfile(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            const data = Object.fromEntries(formData.entries());

            fetch('/api/<?php echo $roommateProfile ? 'update' : 'create'; ?>-roommate-profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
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
        <?php endif; ?>
    </script>
</body>
</html>