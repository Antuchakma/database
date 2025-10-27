<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Roommate.php';

$auth = Auth::getInstance();
$auth->requireRole('student');

$roommate = new Roommate();

// Check if user has a profile
if (!$roommate->hasProfile($_SESSION['user_id'])) {
    header('Location: create-roommate-profile.php');
    exit();
}

$profile = $roommate->getProfile($_SESSION['user_id']);
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = [
            'gender' => $_POST['gender'],
            'budget_min' => $_POST['budget_min'],
            'budget_max' => $_POST['budget_max'],
            'preferred_location' => $_POST['preferred_location'],
            'lifestyle_preferences' => $_POST['lifestyle_preferences'],
            'study_habits' => $_POST['study_habits'],
            'smoking_preference' => $_POST['smoking_preference'],
            'pet_preference' => $_POST['pet_preference']
        ];

        $roommate->updateProfile($_SESSION['user_id'], $data);
        $success = true;
        $profile = $roommate->getProfile($_SESSION['user_id']); // Refresh profile data
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Roommate Profile - Bhalo-Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="card-title mb-4">Edit Your Roommate Profile</h2>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                Your profile has been updated successfully!
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="gender" class="form-label">Gender*</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select gender</option>
                                    <option value="male" <?php echo $profile['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $profile['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $profile['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="budget_min" class="form-label">Minimum Budget (৳)*</label>
                                    <input type="number" class="form-control" id="budget_min" name="budget_min" required
                                           value="<?php echo htmlspecialchars($profile['budget_min']); ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="budget_max" class="form-label">Maximum Budget (৳)*</label>
                                    <input type="number" class="form-control" id="budget_max" name="budget_max" required
                                           value="<?php echo htmlspecialchars($profile['budget_max']); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="preferred_location" class="form-label">Preferred Location*</label>
                                <input type="text" class="form-control" id="preferred_location" name="preferred_location" required
                                       value="<?php echo htmlspecialchars($profile['preferred_location']); ?>">
                                <small class="text-muted">Example: Near KUET gate, Fulbarigate, etc.</small>
                            </div>

                            <div class="mb-3">
                                <label for="lifestyle_preferences" class="form-label">Lifestyle Preferences</label>
                                <textarea class="form-control" id="lifestyle_preferences" name="lifestyle_preferences" rows="3"
                                          placeholder="Describe your lifestyle, daily routine, hobbies, etc."><?php 
                                    echo htmlspecialchars($profile['lifestyle_preferences']); 
                                ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="study_habits" class="form-label">Study Habits</label>
                                <textarea class="form-control" id="study_habits" name="study_habits" rows="3"
                                          placeholder="Describe your study schedule, preferences for quiet hours, group study habits, etc."><?php 
                                    echo htmlspecialchars($profile['study_habits']); 
                                ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="smoking_preference" class="form-label">Smoking Preference*</label>
                                <select class="form-select" id="smoking_preference" name="smoking_preference" required>
                                    <option value="">Select preference</option>
                                    <option value="yes" <?php echo $profile['smoking_preference'] === 'yes' ? 'selected' : ''; ?>>
                                        Smoking allowed
                                    </option>
                                    <option value="no" <?php echo $profile['smoking_preference'] === 'no' ? 'selected' : ''; ?>>
                                        No smoking
                                    </option>
                                    <option value="outside_only" <?php echo $profile['smoking_preference'] === 'outside_only' ? 'selected' : ''; ?>>
                                        Outside only
                                    </option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="pet_preference" class="form-label">Pet Preference*</label>
                                <select class="form-select" id="pet_preference" name="pet_preference" required>
                                    <option value="">Select preference</option>
                                    <option value="yes" <?php echo $profile['pet_preference'] === 'yes' ? 'selected' : ''; ?>>
                                        Pets allowed
                                    </option>
                                    <option value="no" <?php echo $profile['pet_preference'] === 'no' ? 'selected' : ''; ?>>
                                        No pets
                                    </option>
                                    <option value="negotiable" <?php echo $profile['pet_preference'] === 'negotiable' ? 'selected' : ''; ?>>
                                        Negotiable
                                    </option>
                                </select>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                                <a href="roommates.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const budgetMin = parseInt(document.getElementById('budget_min').value);
            const budgetMax = parseInt(document.getElementById('budget_max').value);

            if (budgetMin >= budgetMax) {
                e.preventDefault();
                alert('Maximum budget must be greater than minimum budget');
            }
        });
    </script>
</body>
</html>