<?php
/**
 * Common header + navigation bar.
 * Set $pageTitle (and optionally $metaDescription) before including.
 */
require_once __DIR__ . '/auth.php';

$pageTitle       = $pageTitle ?? 'Buy & Sell Used Products';
$metaDescription = $metaDescription ?? 'ReMarket is a second hand marketplace where you can buy and sell used products near you.';
$currentPage     = basename($_SERVER['PHP_SELF']);

$unreadCount = 0;
if (is_logged_in()) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([current_user_id()]);
    $unreadCount = (int) $stmt->fetchColumn();
}

function nav_active($pages): string
{
    global $currentPage;
    return in_array($currentPage, (array) $pages, true) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230f766e'/%3E%3Cpath d='M18 44V20h14c6 0 10 3 10 8 0 4-3 7-7 7.6L43 44h-7l-7-8h-4v8z M25 31h6c2 0 4-1 4-3s-2-3-4-3h-6z' fill='white'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container nav-wrap">
        <a href="index.php" class="brand" aria-label="ReMarket home">
            <span class="brand__mark"><i class="fa-solid fa-recycle"></i></span>
            <span class="brand__text">Re<b>Market</b></span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false" aria-controls="mainNav">
            <i class="fa-solid fa-bars"></i>
        </button>

        <nav class="main-nav" id="mainNav" aria-label="Main navigation">
            <ul class="nav-links">
                <li><a class="<?= nav_active('index.php') ?>" href="index.php">Home</a></li>
                <li><a class="<?= nav_active(['listings.php', 'ad-details.php']) ?>" href="listings.php">Browse Ads</a></li>
                <li><a class="<?= nav_active('categories.php') ?>" href="categories.php">Categories</a></li>
                <li><a class="<?= nav_active(['my-ads.php', 'edit-ad.php']) ?>" href="my-ads.php">My Ads</a></li>
                <li>
                    <a class="<?= nav_active('messages.php') ?>" href="messages.php">Messages
                        <?php if ($unreadCount > 0): ?><span class="badge-count" title="<?= $unreadCount ?> unread"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li><a class="<?= nav_active('about.php') ?>" href="about.php">About Us</a></li>
                <li><a class="<?= nav_active('contact.php') ?>" href="contact.php">Contact Us</a></li>
            </ul>

            <div class="nav-actions">
                <?php if (is_logged_in()): ?>
                    <span class="user-chip" title="Signed in as <?= e(current_user_name()) ?>">
                        <span class="user-chip__avatar"><?= e(strtoupper(mb_substr(current_user_name(), 0, 1, 'UTF-8'))) ?></span>
                        <span class="user-chip__name"><?= e(explode(' ', current_user_name())[0]) ?></span>
                    </span>
                    <a class="btn btn-ghost btn-sm" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
                <?php else: ?>
                    <a class="btn btn-ghost btn-sm <?= nav_active('login.php') ?>" href="login.php">Login</a>
                    <a class="btn btn-outline btn-sm <?= nav_active('register.php') ?>" href="register.php">Register</a>
                <?php endif; ?>
                <a class="btn btn-accent btn-sm" href="post-ad.php"><i class="fa-solid fa-plus"></i> Post Your Ad</a>
            </div>
        </nav>
    </div>
</header>

<?php $flashes = get_flashes(); ?>
<div class="toast-stack" id="toastStack" aria-live="polite">
    <?php foreach ($flashes as $f):
        $icons = ['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation', 'warning' => 'fa-triangle-exclamation', 'info' => 'fa-circle-info'];
        $type  = isset($icons[$f['type']]) ? $f['type'] : 'info'; ?>
        <div class="toast toast-<?= e($type) ?>" role="alert">
            <i class="fa-solid <?= $icons[$type] ?>"></i>
            <span><?= e($f['message']) ?></span>
            <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
        </div>
    <?php endforeach; ?>
</div>

<main class="site-main">
