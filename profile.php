<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

require_login();

$userId = current_user_id();
$errors = [];
$message = (string) ($_GET['msg'] ?? '');

try {
    $statement = $pdo->prepare(
        "SELECT id, name, email, password, phone, location, state, city, role, status, created_at
         FROM users
         WHERE id = ?
         LIMIT 1"
    );
    $statement->execute([$userId]);
    $user = $statement->fetch();
} catch (PDOException $exception) {
    error_log("Profile load failed: " . $exception->getMessage());
    redirect('login.php?msg=error');
}

if (!$user) {
    redirect('login.php?msg=f1');
}

$form = [
    'name' => (string) $user['name'],
    'phone' => (string) ($user['phone'] ?? ''),
    'location' => (string) ($user['location'] ?? ''),
    'state' => (string) ($user['state'] ?? ''),
    'city' => (string) ($user['city'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('profile.php?msg=csrf');

    $action = (string) ($_POST['action'] ?? '');

    // ----- Profile update action -----
    if ($action === 'profile') {
        $form = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'location' => trim((string) ($_POST['location'] ?? '')),
            'state' => trim((string) ($_POST['state'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
        ];

        $errors = [];

        // Name validation
        if ($form['name'] === '' || mb_strlen($form['name']) > 100) {
            $errors[] = 'Please enter a name up to 100 characters.';
        }

        // Phone validation
        if (mb_strlen($form['phone']) > 20) {
            $errors[] = 'Phone number must be 20 characters or fewer.';
        }

        // Location validation (pickup location, preserved as before)
        if (mb_strlen($form['location']) > 150) {
            $errors[] = 'Location must be 150 characters or fewer.';
        }

        // ----- State / City validation -----
        $hasState = $form['state'] !== '';
        $hasCity = $form['city'] !== '';

        if ($hasState && $hasCity) {
            // Both supplied: validate State–City combination
            if (!is_valid_indian_location($form['state'], $form['city'])) {
                $errors[] = 'Invalid State–City combination. Please check your selections.';
            }
        } elseif (!$hasState && !$hasCity) {
            // Both blank: accepted – profile remains incomplete for My City filtering
        } elseif ($hasState ^ $hasCity) {
            // Only one filled: reject
            $errors[] = 'Please either leave both State and City blank, or enter both.';
        }

        if ($errors === []) {
            try {
                $update = $pdo->prepare(
                    "UPDATE users
                     SET name = ?, phone = ?, state = ?, city = ?, location = ?
                     WHERE id = ?"
                );
                $update->execute([
                    $form['name'],
                    $form['phone'] !== '' ? $form['phone'] : null,
                    $form['state'] !== '' ? $form['state'] : null,
                    $form['city'] !== '' ? $form['city'] : null,
                    $form['location'] !== '' ? $form['location'] : null,
                    $userId,
                ]);

                $_SESSION['user_name'] = $form['name'];

                redirect('profile.php?msg=updated');
            } catch (PDOException $exception) {
                error_log("Profile update failed: " . $exception->getMessage());
                $errors[] = 'Profile update failed. Please try again.';
            }
        }
    } elseif ($action === 'password') {
        // Password change flow (unchanged)
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '') {
            $errors[] = 'Please enter your current password.';
        }

        if (mb_strlen($newPassword) < 8 || mb_strlen($newPassword) > 128) {
            $errors[] = 'New password must be between 8 and 128 characters.';
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password and confirmation do not match.';
        }

        if ($errors === []) {
            if (!password_verify($currentPassword, $user['password'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                try {
                    $update = $pdo->prepare(
                        "UPDATE users SET password = ? WHERE id = ?"
                    );
                    $update->execute([
                        password_hash($newPassword, PASSWORD_DEFAULT),
                        $userId,
                    ]);

                    session_regenerate_id(true);

                    redirect('profile.php?msg=password');
                } catch (PDOException $exception) {
                    error_log("Password change failed: " . $exception->getMessage());
                    $errors[] = 'Password change failed. Please try again.';
                }
            }
        }
    } else {
        $errors[] = 'Invalid profile action.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | BorrowBox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>

<body>

    <?php include 'header.php'; ?>

    <div class="container mt-4 mb-5">

        <div class="bb-page-header">
            <div>
                <h1>My Profile</h1>
                <p>Manage your account details and password.</p>
            </div>
            <a href="home.php" class="btn btn-outline-secondary btn-sm">Back to Home</a>
        </div>

        <div class="row justify-content-center">

            <div class="col-lg-8">

                <?php if ($message === 'updated'): ?>
                    <div class="alert alert-success">Profile updated successfully.</div>
                <?php elseif ($message === 'password'): ?>
                    <div class="alert alert-success">Password changed successfully.</div>
                <?php elseif ($message === 'csrf'): ?>
                    <div class="alert alert-warning">Your session expired. Please try again.</div>
                <?php endif; ?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="card profile-card p-4 mb-4">
                    <h2 class="h5 mb-3">Account Details</h2>

                    <div class="bb-account-meta">
                        <div>
                            <span>Email</span>
                            <strong><?php echo e($user['email']); ?></strong>
                        </div>
                        <div>
                            <span>Role</span>
                            <strong><?php echo e(ucfirst((string) $user['role'])); ?></strong>
                        </div>
                        <div>
                            <span>Status</span>
                            <strong><?php echo e(ucfirst((string) $user['status'])); ?></strong>
                        </div>
                    </div>

                    <form action="profile.php" method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="profile">

                        <div class="mb-3">
                            <label class="form-label" for="profile-name">Full Name</label>
                            <input type="text" id="profile-name" name="name" class="form-control" maxlength="100"
                                value="<?php echo e($form['name']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profile-phone">Phone Number</label>
                            <input type="text" id="profile-phone" name="phone" class="form-control" maxlength="20"
                                value="<?php echo e($form['phone']); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profile-location">Pickup Location</label>
                            <input type="text" id="profile-location" name="location" class="form-control" maxlength="150"
                                value="<?php echo e($form['location']); ?>">
                            <span class="text-muted small">Preserved independently from State/City.</span>
                        </div>

                        <!-- State dropdown -->
                        <div class="mb-3">
                            <label class="form-label" for="profile-state">State</label>
                            <select id="profile-state" name="state" class="form-control">
                                <option value="">Select state</option>
                                <?php foreach (get_indian_states() as $state): ?>
                                    <option value="<?php echo e($state); ?>" 
                                        <?php echo $form['state'] === $state ? 'selected' : ''; ?>>
                                        <?php echo e($state); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- City dropdown (dependent on State) -->
                        <div class="mb-3">
                            <label class="form-label" for="profile-city">City</label>
                            <select id="profile-city" name="city" class="form-control">
                                <option value="">Select city</option>
                                <?php 
                                    $selectedState = $form['state'];
                                    $cities = get_indian_cities($selectedState);
                                    foreach ($cities as $city): 
                                ?>
                                <option value="<?php echo e($city); ?>" 
                                    <?php echo $form['city'] === $city ? 'selected' : ''; ?>>
                                    <?php echo e($city); ?>
                                </option>
                                <?php endforeach; ?>
                                <?php if (empty($selectedState)): ?>
                                <option value="" disabled><small>Select state first</small></option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Profile</button>
                    </form>
                </div>

                <div class="card profile-card p-4">
                    <h2 class="h5 mb-3">Change Password</h2>

                    <form action="profile.php" method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="password">

                        <div class="mb-3">
                            <label class="form-label" for="profile-current-password">Current Password</label>
                            <input type="password" id="profile-current-password" name="current_password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profile-new-password">New Password</label>
                            <input type="password" id="profile-new-password" name="new_password" class="form-control"
                                minlength="8" maxlength="128" required>
                            <div class="form-text">Use 8 to 128 characters.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profile-confirm-password">Confirm New Password</label>
                            <input type="password" id="profile-confirm-password" name="confirm_password" class="form-control"
                                minlength="8" maxlength="128" required>
                        </div>

                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const cityData = <?= json_encode(get_indian_locations(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_SUBST) ?>;
        const stateSelect = document.querySelector('select[name="profile-state"]');
        const citySelect = document.querySelector('select[name="profile-city"]');

        stateSelect.addEventListener('change', function() {
            const state = this.value;
            const cities = cityData[state] || [];
            citySelect.innerHTML = '<option value="">Select city</option>';
            citySelect.disabled = false;
            cities.forEach(city => {
                const opt = document.createElement('option');
                opt.value = opt.textContent = city;
                citySelect.appendChild(opt);
            });
        });

        // On page load, if a state is already selected from the PHP form,
        // immediately populate the city options (no user interaction needed)
        document.addEventListener('DOMContentLoaded', function() {
            const initialState = '<?php echo $form["state"] ?? ""; ?>';
            if (initialState) {
                const cities = cityData[initialState] || [];
                citySelect.innerHTML = '<option value="">Select city</option>';
                cities.forEach(city => {
                    const opt = document.createElement('option');
                    opt.value = opt.textContent = city;
                    citySelect.appendChild(opt);
                });
            }
        });
    </script>
</body>

</html>