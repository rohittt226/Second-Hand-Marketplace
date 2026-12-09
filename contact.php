<?php
require_once __DIR__ . '/includes/auth.php';

$contactErrors = [];
$contactOld    = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

// Pre-fill for logged-in users
if (is_logged_in()) {
    $contactOld['name']  = current_user_name();
    $contactOld['email'] = (string) ($_SESSION['user_email'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $contactOld = [
        'name'    => trim((string) ($_POST['name'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'subject' => trim((string) ($_POST['subject'] ?? '')),
        'message' => trim((string) ($_POST['message'] ?? '')),
    ];

    $len = str_length($contactOld['name']);
    if ($len < 2 || $len > 100) {
        $contactErrors['name'] = 'Please enter your name (2–100 characters).';
    }
    if (!filter_var($contactOld['email'], FILTER_VALIDATE_EMAIL) || strlen($contactOld['email']) > 150) {
        $contactErrors['email'] = 'Please enter a valid email address.';
    }
    $len = str_length($contactOld['subject']);
    if ($len < 3 || $len > 150) {
        $contactErrors['subject'] = 'Subject must be between 3 and 150 characters.';
    }
    $len = str_length($contactOld['message']);
    if ($len < 10 || $len > 2000) {
        $contactErrors['message'] = 'Message must be between 10 and 2000 characters.';
    }

    if (!$contactErrors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $stmt->execute([$contactOld['name'], $contactOld['email'], $contactOld['subject'], $contactOld['message']]);
            flash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
            redirect('contact.php');
        } catch (PDOException $ex) {
            $contactErrors['general'] = 'We could not send your message right now. Please try again later.';
        }
    }
}

$pageTitle = 'Contact Us';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1>Contact Us</h1>
        <p>Questions, feedback or need help with an ad? We'd love to hear from you.</p>
    </div>
</section>

<section class="section">
    <div class="container contact-grid">
        <aside class="contact-info">
            <h2>Get in touch</h2>
            <p style="color:#ccfbf1">Our support team usually replies within one business day.</p>
            <ul style="margin-top:26px">
                <li><i class="fa-solid fa-location-dot"></i><div><small>Office</small>21, Vijay Nagar, Indore,<br>Madhya Pradesh 452010</div></li>
                <li><i class="fa-solid fa-phone"></i><div><small>Phone</small><a href="tel:+919876500000">+91 98765 00000</a></div></li>
                <li><i class="fa-solid fa-envelope"></i><div><small>Email</small><a href="mailto:support@remarket.example">support@remarket.example</a></div></li>
                <li><i class="fa-regular fa-clock"></i><div><small>Working hours</small>Mon – Sat, 9:00 AM – 6:00 PM</div></li>
            </ul>
        </aside>

        <div class="panel">
            <h2>Send us a message</h2>
            <p class="text-muted">Fill in the form and we'll respond by email.</p>
            <?php require __DIR__ . '/includes/contact-form.php'; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
