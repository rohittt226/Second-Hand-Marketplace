<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$email = '';

// Optional ?next=page.php?id=1 so guests return where they were after login
if (isset($_GET['next']) && is_string($_GET['next'])
    && preg_match('/^[a-z\-]+\.php(\?[A-Za-z0-9=&%_.\-]*)?$/', $_GET['next'])) {
    $_SESSION['redirect_after_login'] = $_GET['next'];
}

// "Remember my email" cookie (stores only the email address, never the password)
if (!empty($_COOKIE['remember_email']) && is_string($_COOKIE['remember_email'])) {
    $cookieEmail = $_COOKIE['remember_email'];
    if (filter_var($cookieEmail, FILTER_VALIDATE_EMAIL)) {
        $email = $cookieEmail;
    }
}
$rememberChecked = $email !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email           = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password        = (string) ($_POST['password'] ?? '');
    $rememberChecked = !empty($_POST['remember']);

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Upgrade the hash silently if PHP's default algorithm/cost has changed
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            login_user($user);

            if ($rememberChecked) {
                set_site_cookie('remember_email', $user['email'], 60);
            } else {
                clear_site_cookie('remember_email');
            }

            flash('success', 'Welcome back, ' . explode(' ', $user['name'])[0] . '!');

            $next = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            redirect($next);
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-card__head">
            <div class="auth-card__icon"><i class="fa-solid fa-right-to-bracket"></i></div>
            <h1>Welcome back</h1>
            <p>Log in to manage your ads and messages.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="login.php" data-validate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="email">Email address</label>
                <div class="input-icon">
                    <i class="fa-regular fa-envelope lead-icon"></i>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" data-rules="required|email" autocomplete="email" <?= $email === '' ? 'autofocus' : '' ?>>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon">
                    <i class="fa-solid fa-lock lead-icon"></i>
                    <input class="form-control" type="password" id="password" name="password" placeholder="Your password" data-rules="required" autocomplete="current-password" <?= $email !== '' ? 'autofocus' : '' ?>>
                    <button type="button" class="toggle-pass" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                </div>
            </div>

            <div class="form-actions-split">
                <label class="checkbox"><input type="checkbox" name="remember" value="1" <?= $rememberChecked ? 'checked' : '' ?>> Remember my email</label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block js-loading"><i class="fa-solid fa-right-to-bracket"></i> Log in</button>
        </form>

        <p class="auth-card__foot">New to ReMarket? <a href="register.php">Create an account</a></p>
        <div class="alert alert-info" style="margin:18px 0 0">
            <i class="fa-solid fa-circle-info"></i>
            <span><strong>Demo account:</strong> aarav@example.com &nbsp;/&nbsp; Demo@123</span>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
