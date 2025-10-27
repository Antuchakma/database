<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Roommate.php';

$auth = Auth::getInstance();
$auth->requireRole('student');

if (!isset($_GET['id'])) {
    header('Location: roommates.php');
    exit();
}

$roommate = new Roommate();
$profile = $roommate->getProfile($_GET['id']);

if (!$profile) {
    header('Location: roommates.php');
    exit();
}

// Get compatibility score if user has a profile
$compatibility = null;
if ($roommate->hasProfile($_SESSION['user_id'])) {
    try {
        $matches = $roommate->findMatches($_SESSION['user_id']);
        foreach ($matches as $match) {
            if ($match['user_id'] == $_GET['id']) {
                $compatibility = $match['compatibility_score'];
                break;
            }
        }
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
    <title>View Profile - <?php echo htmlspecialchars($profile['full_name']); ?> - Bhalo-Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-md-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-body text-center">
                        <div class="avatar-circle mx-auto mb-3">
                            <?php echo strtoupper(substr($profile['full_name'], 0, 1)); ?>
                        </div>
                        <h3 class="card-title"><?php echo htmlspecialchars($profile['full_name']); ?></h3>
                        <p class="text-muted mb-2"><?php echo ucfirst($profile['gender']); ?></p>
                        
                        <?php if ($compatibility !== null): ?>
                            <div class="compatibility-score mb-3">
                                <div class="progress">
                                    <div class="progress-bar bg-success" 
                                         role="progressbar"
                                         style="width: <?php echo $compatibility; ?>%"
                                         aria-valuenow="<?php echo $compatibility; ?>"
                                         aria-valuemin="0"
                                         aria-valuemax="100">
                                        <?php echo $compatibility; ?>% Match
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-grid gap-2">
                            <a href="messages.php?user=<?php echo $profile['user_id']; ?>" 
                               class="btn btn-primary">
                                <i class="bi bi-chat"></i> Message
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Contact Information</h5>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="bi bi-envelope text-muted me-2"></i>
                                <?php echo htmlspecialchars($profile['email']); ?>
                            </li>
                            <?php if ($profile['phone']): ?>
                                <li>
                                    <i class="bi bi-telephone text-muted me-2"></i>
                                    <?php echo htmlspecialchars($profile['phone']); ?>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <!-- Basic Information -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Basic Information</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong>Location Preference:</strong><br>
                                    <?php echo htmlspecialchars($profile['preferred_location']); ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong>Budget Range:</strong><br>
                                    ৳<?php echo number_format($profile['budget_min']); ?> - 
                                    ৳<?php echo number_format($profile['budget_max']); ?> /month
                                </p>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong>Smoking:</strong><br>
                                    <?php
                                        $smoking = [
                                            'yes' => 'Smoking allowed',
                                            'no' => 'No smoking',
                                            'outside_only' => 'Outside only'
                                        ];
                                        echo $smoking[$profile['smoking_preference']];
                                    ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong>Pets:</strong><br>
                                    <?php
                                        $pets = [
                                            'yes' => 'Pets allowed',
                                            'no' => 'No pets',
                                            'negotiable' => 'Negotiable'
                                        ];
                                        echo $pets[$profile['pet_preference']];
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lifestyle -->
                <?php if ($profile['lifestyle_preferences']): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Lifestyle Preferences</h5>
                            <p class="card-text">
                                <?php echo nl2br(htmlspecialchars($profile['lifestyle_preferences'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Study Habits -->
                <?php if ($profile['study_habits']): ?>
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">Study Habits</h5>
                            <p class="card-text">
                                <?php echo nl2br(htmlspecialchars($profile['study_habits'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>