<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old    = ['name' => '', 'email' => '', 'mobile' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['name']   = trim((string) ($_POST['name'] ?? ''));
    $old['email']  = strtolower(trim((string) ($_POST['email'] ?? '')));
    $old['mobile'] = clean_mobile(trim((string) ($_POST['mobile'] ?? '')));
    $password      = (string) ($_POST['password'] ?? '');
    $confirm       = (string) ($_POST['confirm_password'] ?? '');

    $nameLen = str_length($old['name']);
    if ($nameLen < 2 || $nameLen > 100) {
        $errors['name'] = 'Please enter your full name (2–100 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!is_valid_mobile($old['mobile'])) {
        $errors['mobile'] = 'Enter a valid 10-digit Indian mobile number.';
    }
    if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Password must be 8–72 characters with at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Prevent duplicate e-mail registrations
    if (!isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already registered. Try logging in instead.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, mobile, password) VALUES (?, ?, ?, ?)');
            $stmt->execute([$old['name'], $old['email'], $old['mobile'], password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Account created successfully! Please log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { // unique key race condition
                $errors['email'] = 'This email is already registered. Try logging in instead.';
            } else {
                $errors['general'] = 'Something went wrong while creating your account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create your account';
require __DIR__ . '/includes/header.php';

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="field-error server">' . e($errors[$key]) . '</div>' : '';
}
?>

<div class="auth-wrap">
    <div class="auth-card auth-card--wide">
        <div class="auth-card__head">
            <div class="auth-card__icon"><i class="fa-solid fa-user-plus"></i></div>
            <h1>Create your account</h1>
            <p>Join ReMarket to buy, sell and chat with people near you.</p>
        </div>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span><?= e($errors['general']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="register.php" data-validate autocomplete="on">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="name">Full name <span class="req">*</span></label>
                <div class="input-icon">
                    <i class="fa-regular fa-user lead-icon"></i>
                    <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" type="text" id="name" name="name" value="<?= e($old['name']) ?>" placeholder="e.g. Aarav Sharma" data-rules="required|minlen:2|maxlen:100" autocomplete="name">
                </div>
                <?= field_error($errors, 'name') ?>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email address <span class="req">*</span></label>
                    <div class="input-icon">
                        <i class="fa-regular fa-envelope lead-icon"></i>
                        <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="you@example.com" data-rules="required|email" autocomplete="email">
                    </div>
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="form-group">
                    <label for="mobile">Mobile number <span class="req">*</span></label>
                    <div class="input-icon">
                        <i class="fa-solid fa-phone lead-icon"></i>
                        <input class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" type="tel" id="mobile" name="mobile" value="<?= e($old['mobile']) ?>" placeholder="10-digit number" inputmode="numeric" data-rules="required|mobile" autocomplete="tel">
                    </div>
                    <?= field_error($errors, 'mobile') ?>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password <span class="req">*</span></label>
                    <div class="input-icon">
                        <i class="fa-solid fa-lock lead-icon"></i>
                        <input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" type="password" id="password" name="password" placeholder="Min. 8 characters" data-rules="required|password" autocomplete="new-password">
                        <button type="button" class="toggle-pass" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    <?= field_error($errors, 'password') ?>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm password <span class="req">*</span></label>
                    <div class="input-icon">
                        <i class="fa-solid fa-lock lead-icon"></i>
                        <input class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" data-rules="required|match:#password" autocomplete="new-password">
                        <button type="button" class="toggle-pass" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    <?= field_error($errors, 'confirm_password') ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block js-loading"><i class="fa-solid fa-user-check"></i> Create account</button>
        </form>

        <p class="auth-card__foot">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
