<?php

require_once __DIR__ . '/functions.php';

$errors = $_SESSION['register_errors'] ?? [];
$old = $_SESSION['register_old'] ?? [];
$message = (string) ($_GET['msg'] ?? '');

unset($_SESSION['register_errors'], $_SESSION['register_old']);

if (!is_array($errors)) {
    $errors = [];
}

if (!is_array($old)) {
    $old = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | BorrowBox</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=<?= (int) filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>

<body>

    <div class="container d-flex justify-content-center align-items-center min-vh-100 py-5">
        <div class="col-md-5">
            <div class="card register-card p-4">
                <h2 class="text-center mb-4">Create Account</h2>

                <?php if ($message === 'csrf'): ?>
                    <div class="alert alert-warning">Your session expired. Please try again.</div>
                <?php endif; ?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="save.php" method="post">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter your full name"
                            value="<?php echo e($old['name'] ?? ''); ?>" maxlength="100" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter your email"
                            value="<?php echo e($old['email'] ?? ''); ?>" maxlength="150" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Create a password"
                            minlength="8" maxlength="128" required>
                        <div class="form-text">Use 8 to 128 characters.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="Enter your phone number"
                            value="<?php echo e($old['phone'] ?? ''); ?>" maxlength="20">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">State</label>
                        <select name="state" class="form-control" required>
                            <option value="">Select state</option>
                            <?php foreach (get_indian_states() as $state): ?>
                                <option value="<?php echo e($state); ?>" 
                                    <?php echo ($old['state'] ?? '') === $state ? 'selected' : ''; ?>>
                                    <?php echo e($state); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">City</label>
                        <select name="city" class="form-control" required>
                            <option value="">Select city</option>
                            <?php 
                                $selectedState = $old['state'] ?? '';
                                $cities = get_indian_cities($selectedState);
                                foreach ($cities as $city): 
                            ?>
                            <option value="<?php echo e($city); ?>" 
                                <?php echo ($old['city'] ?? '') === $city ? 'selected' : ''; ?>>
                                <?php echo e($city); ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if (empty($selectedState)): ?>
                            <option value="" disabled><small>Select state first</small></option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" placeholder="Enter your location"
                            value="<?php echo e($old['location'] ?? ''); ?>" maxlength="150">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2">Register</button>
                </form>

                <div class="text-center mt-3">
                    <p class="mb-0">Already have an account? <a href="login.php" class="text-decoration-none">Login here</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const cityData = <?= json_encode(get_indian_locations(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const stateSelect = document.querySelector('select[name="state"]');
        const citySelect = document.querySelector('select[name="city"]');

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

        // On page load, if a state is already selected (e.g. form returned with errors),
        // immediately populate the city options so the user sees cities without
        // having to re-select the state.
        document.addEventListener('DOMContentLoaded', function() {
            const initialState = stateSelect.value;
            if (initialState) {
                const cities = cityData[initialState] || [];
                citySelect.innerHTML = '<option value="">Select city</option>';
                citySelect.disabled = false;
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