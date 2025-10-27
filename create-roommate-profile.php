<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Roommate.php';

$auth = Auth::getInstance();
$auth->requireRole('student');

$roommate = new Roommate();
$errors = [];
$success = false;

// Check if user already has a profile
if ($roommate->hasProfile($_SESSION['user_id'])) {
    header('Location: edit-roommate-profile.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = [
            'user_id' => $_SESSION['user_id'],
            'gender' => $_POST['gender'],
            'budget_min' => $_POST['budget_min'],
            'budget_max' => $_POST['budget_max'],
            'preferred_location' => $_POST['preferred_location'],
            'lifestyle_preferences' => $_POST['lifestyle_preferences'],
            'study_habits' => $_POST['study_habits'],
            'smoking_preference' => $_POST['smoking_preference'],
            'pet_preference' => $_POST['pet_preference']
        ];

        $roommate->createProfile($data);
        header('Location: roommates.php?success=profile_created');
        exit();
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
    <title>Create Roommate Profile - Bhalo-Basha</title>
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
                        <h2 class="card-title mb-4">Create Your Roommate Profile</h2>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="gender" class="form-label">Gender*</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="budget_min" class="form-label">Minimum Budget (৳)*</label>
                                    <input type="number" class="form-control" id="budget_min" name="budget_min" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="budget_max" class="form-label">Maximum Budget (৳)*</label>
                                    <input type="number" class="form-control" id="budget_max" name="budget_max" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="preferred_location" class="form-label">Preferred Location*</label>
                                <input type="text" class="form-control" id="preferred_location" name="preferred_location" required>
                                <small class="text-muted">Example: Near KUET gate, Fulbarigate, etc.</small>
                            </div>

                            <div class="mb-3">
                                <label for="lifestyle_preferences" class="form-label">Lifestyle Preferences</label>
                                <textarea class="form-control" id="lifestyle_preferences" name="lifestyle_preferences" rows="3"
                                          placeholder="Describe your lifestyle, daily routine, hobbies, etc."></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="study_habits" class="form-label">Study Habits</label>
                                <textarea class="form-control" id="study_habits" name="study_habits" rows="3"
                                          placeholder="Describe your study schedule, preferences for quiet hours, group study habits, etc."></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="smoking_preference" class="form-label">Smoking Preference*</label>
                                <select class="form-select" id="smoking_preference" name="smoking_preference" required>
                                    <option value="">Select preference</option>
                                    <option value="yes">Smoking allowed</option>
                                    <option value="no">No smoking</option>
                                    <option value="outside_only">Outside only</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="pet_preference" class="form-label">Pet Preference*</label>
                                <select class="form-select" id="pet_preference" name="pet_preference" required>
                                    <option value="">Select preference</option>
                                    <option value="yes">Pets allowed</option>
                                    <option value="no">No pets</option>
                                    <option value="negotiable">Negotiable</option>
                                </select>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Create Profile</button>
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