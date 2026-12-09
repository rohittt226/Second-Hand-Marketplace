<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$categories  = get_categories($pdo);
$categoryIds = array_map(function ($c) { return (int) $c['id']; }, $categories);

$adErrors = [];
$adValues = [
    'title' => '', 'description' => '', 'category_id' => 0, 'price' => '',
    'item_condition' => '', 'location' => '', 'contact' => '',
];

// Pre-fill the contact number with the user's registered mobile
$stmt = $pdo->prepare('SELECT mobile FROM users WHERE id = ?');
$stmt->execute([current_user_id()]);
$adValues['contact'] = (string) $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    [$adErrors, $clean] = validate_ad_input($_POST, $categoryIds);
    // keep what the user typed so the form is not emptied on error
    $adValues = array_merge($adValues, [
        'title'          => trim((string) ($_POST['title'] ?? '')),
        'description'    => trim((string) ($_POST['description'] ?? '')),
        'category_id'    => (int) ($_POST['category_id'] ?? 0),
        'price'          => trim((string) ($_POST['price'] ?? '')),
        'item_condition' => (string) ($_POST['item_condition'] ?? ''),
        'location'       => trim((string) ($_POST['location'] ?? '')),
        'contact'        => trim((string) ($_POST['contact'] ?? '')),
    ]);

    $imageName = null;
    if (!$adErrors) {
        $imgError  = null;
        $imageName = handle_image_upload($_FILES['image'] ?? [], $imgError);
        if ($imgError) {
            $adErrors['image'] = $imgError;
        }
    }

    if (!$adErrors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO ads (user_id, category_id, title, description, price, item_condition, location, contact, image, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "Available")'
            );
            $stmt->execute([
                current_user_id(), $clean['category_id'], $clean['title'], $clean['description'],
                $clean['price'], $clean['item_condition'], $clean['location'], $clean['contact'], $imageName,
            ]);
            $newId = (int) $pdo->lastInsertId();
            flash('success', 'Your ad has been published successfully!');
            redirect('ad-details.php?id=' . $newId);
        } catch (PDOException $ex) {
            delete_image_file($imageName); // don't leave an orphan file behind
            $adErrors['general'] = 'We could not save your ad. Please try again.';
        }
    }
}

$isEdit     = false;
$formAction = 'post-ad.php';
$pageTitle  = 'Post Your Ad';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1>Post your ad</h1>
        <p>Reach thousands of buyers – it's free and takes only a few minutes.</p>
    </div>
</section>

<div class="form-page">
    <div class="panel">
        <?php require __DIR__ . '/includes/ad-form.php'; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
