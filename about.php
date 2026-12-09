<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle       = 'About Us';
$metaDescription = 'Learn about ReMarket – a trusted second hand marketplace to buy and sell pre-loved products locally.';

$totalAds   = (int) $pdo->query("SELECT COUNT(*) FROM ads")->fetchColumn();
$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalCats  = count(get_categories($pdo));

$contactErrors = [];
$contactOld    = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
if (is_logged_in()) {
    $contactOld['name']  = current_user_name();
    $contactOld['email'] = (string) ($_SESSION['user_email'] ?? '');
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1>About ReMarket</h1>
        <p>A simple, safe and friendly way to buy and sell pre-loved products.</p>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div>
            <h2>Our purpose</h2>
            <p>ReMarket was created with one idea in mind: <strong>good things deserve a second life</strong>. Every home has phones, furniture, books and gadgets that are no longer used but are still perfectly useful for someone else.</p>
            <p>Our platform connects sellers and buyers in the same city so that products change hands quickly, safely and at fair prices – saving money for buyers, earning extra cash for sellers, and reducing waste for everyone.</p>
            <ul class="checklist">
                <li><i class="fa-solid fa-circle-check"></i><span>Free to post an ad – no hidden charges or commissions.</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span>Chat directly with buyers and sellers inside ReMarket.</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span>Simple tools to edit, mark as sold or delete your ads at any time.</span></li>
            </ul>
        </div>
        <div class="about-visual" aria-hidden="true"><i class="fa-solid fa-recycle"></i></div>
    </div>
</section>

<section class="section section--white">
    <div class="container">
        <div class="section-head"><div><h2>Platform features</h2><p>Everything you need to buy and sell with confidence.</p></div></div>
        <div class="feature-grid">
            <div class="feature reveal"><i class="fa-solid fa-bullhorn"></i><h3>Post ads in minutes</h3><p>Add photos, price, condition and location. Your ad goes live instantly.</p></div>
            <div class="feature reveal"><i class="fa-solid fa-filter"></i><h3>Powerful search &amp; filters</h3><p>Filter by category, price and condition, and sort by newest or price.</p></div>
            <div class="feature reveal"><i class="fa-solid fa-comments"></i><h3>Built-in messaging</h3><p>Send and reply to messages with read receipts, without sharing personal details.</p></div>
            <div class="feature reveal"><i class="fa-solid fa-shield-halved"></i><h3>Secure accounts</h3><p>Passwords are hashed and every form is protected against common attacks.</p></div>
            <div class="feature reveal"><i class="fa-solid fa-list-check"></i><h3>Manage your ads</h3><p>Edit details, replace images, mark items as sold or remove ads whenever you like.</p></div>
            <div class="feature reveal"><i class="fa-solid fa-mobile-screen"></i><h3>Works on every device</h3><p>A fully responsive design for mobiles, tablets and desktops.</p></div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="stat-grid" style="margin-bottom:0">
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-tags"></i></div><div><strong><?= number_format($totalAds) ?></strong><span>Ads posted</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-users"></i></div><div><strong><?= number_format($totalUsers) ?></strong><span>Registered members</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-layer-group"></i></div><div><strong><?= $totalCats ?></strong><span>Categories</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-hand-holding-heart"></i></div><div><strong>100%</strong><span>Free to use</span></div></div>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="container" style="max-width:820px">
        <div class="section-head"><div><h2>Frequently asked questions</h2></div></div>
        <div class="faq">
            <details><summary>Is it free to post an ad?</summary><p>Yes. Creating an account and posting ads on ReMarket is completely free.</p></details>
            <details><summary>How do I contact a seller?</summary><p>Open any ad and use the <em>Send Message</em> box, or reveal the seller's contact number. You will need to be logged in.</p></details>
            <details><summary>How can I stay safe when meeting a buyer or seller?</summary><p>Meet in a public place during the day, inspect the item before paying, and never share OTPs or banking passwords.</p></details>
            <details><summary>How do I mark an item as sold?</summary><p>Go to <strong>My Ads</strong> and click <em>Mark as Sold</em>. You can switch it back to Available at any time.</p></details>
        </div>
    </div>
</section>

<section class="section" id="contact">
    <div class="container contact-grid">
        <aside class="contact-info">
            <h2>Contact Us</h2>
            <p style="color:#ccfbf1">Have a question or suggestion? Reach out to the ReMarket team.</p>
            <ul style="margin-top:26px">
                <li><i class="fa-solid fa-location-dot"></i><div><small>Office</small>21, Vijay Nagar, Indore,<br>Madhya Pradesh 452010</div></li>
                <li><i class="fa-solid fa-phone"></i><div><small>Phone</small><a href="tel:+919876500000">+91 98765 00000</a></div></li>
                <li><i class="fa-solid fa-envelope"></i><div><small>Email</small><a href="mailto:support@remarket.example">support@remarket.example</a></div></li>
            </ul>
        </aside>
        <div class="panel">
            <h2>Send us a message</h2>
            <?php require __DIR__ . '/includes/contact-form.php'; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
