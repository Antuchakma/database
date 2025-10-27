<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Apartment.php';

$auth = Auth::getInstance();
$auth->requireRole('owner');

if (!isset($_GET['id'])) {
    header('Location: my-apartments.php');
    exit();
}

$apartment = new Apartment();
$apartmentId = $_GET['id'];
$apt = $apartment->getById($apartmentId);

// Verify ownership
if (!$apt || $apt['owner_id'] != $_SESSION['user_id']) {
    header('Location: my-apartments.php');
    exit();
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = [
            'title' => $_POST['title'],
            'description' => $_POST['description'],
            'rent' => $_POST['rent'],
            'location' => $_POST['location'],
            'bedrooms' => $_POST['bedrooms'],
            'bathrooms' => $_POST['bathrooms'],
            'available_from' => $_POST['available_from'],
            'status' => $_POST['status']
        ];

        $apartment->update($apartmentId, $data, !empty($_FILES['images']['name'][0]) ? $_FILES['images'] : null);
        header('Location: my-apartments.php?success=updated');
        exit();
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}

// Get apartment images
$images = $apartment->getImages($apartmentId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Apartment - Bhalo-Basha</title>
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
                        <h2 class="card-title mb-4">Edit Apartment</h2>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="title" class="form-label">Title*</label>
                                <input type="text" class="form-control" id="title" name="title" required
                                       value="<?php echo htmlspecialchars($apt['title']); ?>">
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description*</label>
                                <textarea class="form-control" id="description" name="description" rows="4" required><?php 
                                    echo htmlspecialchars($apt['description']); 
                                ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="rent" class="form-label">Monthly Rent (৳)*</label>
                                    <input type="number" class="form-control" id="rent" name="rent" required
                                           value="<?php echo htmlspecialchars($apt['rent']); ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="location" class="form-label">Location*</label>
                                    <input type="text" class="form-control" id="location" name="location" required
                                           value="<?php echo htmlspecialchars($apt['location']); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="bedrooms" class="form-label">Bedrooms*</label>
                                    <input type="number" class="form-control" id="bedrooms" name="bedrooms" required
                                           value="<?php echo htmlspecialchars($apt['bedrooms']); ?>">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label for="bathrooms" class="form-label">Bathrooms*</label>
                                    <input type="number" class="form-control" id="bathrooms" name="bathrooms" required
                                           value="<?php echo htmlspecialchars($apt['bathrooms']); ?>">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label for="available_from" class="form-label">Available From*</label>
                                    <input type="date" class="form-control" id="available_from" name="available_from" required
                                           value="<?php echo htmlspecialchars($apt['available_from']); ?>">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label for="status" class="form-label">Status*</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="available" <?php echo $apt['status'] === 'available' ? 'selected' : ''; ?>>
                                            Available
                                        </option>
                                        <option value="booked" <?php echo $apt['status'] === 'booked' ? 'selected' : ''; ?>>
                                            Booked
                                        </option>
                                        <option value="maintenance" <?php echo $apt['status'] === 'maintenance' ? 'selected' : ''; ?>>
                                            Maintenance
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <!-- Current Images -->
                            <div class="mb-3">
                                <label class="form-label">Current Images</label>
                                <div class="row">
                                    <?php foreach ($images as $image): ?>
                                        <div class="col-md-3 mb-2">
                                            <div class="position-relative">
                                                <img src="<?php echo $image['image_path']; ?>" 
                                                     class="img-thumbnail" 
                                                     alt="Apartment image">
                                                <?php if ($image['is_primary']): ?>
                                                    <span class="badge bg-primary position-absolute top-0 end-0 m-1">
                                                        Primary
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- New Images -->
                            <div class="mb-3">
                                <label for="images" class="form-label">Add New Images</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                                <small class="text-muted">Max 5 images, each under 5MB.</small>
                            </div>

                            <div class="mb-3" id="imagePreview">
                                <!-- New image previews will be inserted here -->
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Update Apartment</button>
                                <a href="my-apartments.php" class="btn btn-outline-secondary">Cancel</a>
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
        // Image preview functionality
        document.getElementById('images').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            if (this.files.length > 5) {
                alert('You can only upload up to 5 images');
                this.value = '';
                return;
            }

            for (let i = 0; i < this.files.length; i++) {
                const file = this.files[i];
                if (file.size > 5 * 1024 * 1024) {
                    alert('File ' + file.name + ' is too large. Maximum size is 5MB.');
                    this.value = '';
                    preview.innerHTML = '';
                    return;
                }

                const reader = new FileReader();
                const div = document.createElement('div');
                div.className = 'mb-2';
                
                reader.onload = function(e) {
                    div.innerHTML = `
                        <img src="${e.target.result}" class="img-thumbnail" style="height: 100px;">
                    `;
                }
                
                reader.readAsDataURL(file);
                preview.appendChild(div);
            }
        });
    </script>
</body>
</html>