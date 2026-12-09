<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

// Only the owner may edit: the query itself filters on user_id
$stmt = $pdo->prepare('SELECT * FROM ads WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$id, current_user_id()]);
$ad = $stmt->fetch();

if (!$ad) {
    flash('error', 'Advertisement not found, or you do not have permission to edit it.');
    redirect('my-ads.php');
}

$categories  = get_categories($pdo);
$categoryIds = array_map(function ($c) { return (int) $c['id']; }, $categories);

$adErrors = [];
$adValues = [
    'title'          => $ad['title'],
    'description'    => $ad['description'],
    'category_id'    => (int) $ad['category_id'],
    'price'          => rtrim(rtrim((string) $ad['price'], '0'), '.'),
    'item_condition' => $ad['item_condition'],
    'location'       => $ad['location'],
    'contact'        => $ad['contact'],
    'status'         => $ad['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    [$adErrors, $clean] = validate_ad_input($_POST, $categoryIds);
    $status = (string) ($_POST['status'] ?? $ad['status']);
    if (!in_array($status, AD_STATUSES, true)) {
        $status = $ad['status'];
    }
    $adValues = [
        'title'          => trim((string) ($_POST['title'] ?? '')),
        'description'    => trim((string) ($_POST['description'] ?? '')),
        'category_id'    => (int) ($_POST['category_id'] ?? 0),
        'price'          => trim((string) ($_POST['price'] ?? '')),
        'item_condition' => (string) ($_POST['item_condition'] ?? ''),
        'location'       => trim((string) ($_POST['location'] ?? '')),
        'contact'        => trim((string) ($_POST['contact'] ?? '')),
        'status'         => $status,
    ];

    $newImage = null;
    if (!$adErrors) {
        $imgError = null;
        $newImage = handle_image_upload($_FILES['image'] ?? [], $imgError);
        if ($imgError) {
            $adErrors['image'] = $imgError;
        }
    }

    if (!$adErrors) {
        // Decide what the image column becomes
        $imageToStore = $ad['image'];
        if ($newImage !== null) {
            $imageToStore = $newImage;
        } elseif (!empty($_POST['remove_image'])) {
            $imageToStore = null;
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE ads
                 SET category_id = ?, title = ?, description = ?, price = ?, item_condition = ?,
                     location = ?, contact = ?, image = ?, status = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $clean['category_id'], $clean['title'], $clean['description'], $clean['price'],
                $clean['item_condition'], $clean['location'], $clean['contact'], $imageToStore,
                $status, $id, current_user_id(),
            ]);

            // Remove the old file only after the database update succeeded
            if ($imageToStore !== $ad['image']) {
                delete_image_file($ad['image']);
            }
            flash('success', 'Your ad has been updated.');
            redirect('ad-details.php?id=' . $id);
        } catch (PDOException $ex) {
            delete_image_file($newImage);
            $adErrors['general'] = 'We could not update your ad. Please try again.';
        }
    }
}

$isEdit          = true;
$formAction      = 'edit-ad.php?id=' . $id;
$currentImageUrl = ad_image_url($ad['image']);
$pageTitle       = 'Edit Ad';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1>Edit your ad</h1>
        <p>Update the details, replace the photo or change the status.</p>
    </div>
</section>

<div class="form-page">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="my-ads.php">My Ads</a> <i class="fa-solid fa-chevron-right"></i>
        <span>Edit #<?= (int) $ad['id'] ?></span>
    </nav>
    <div class="panel">
        <?php require __DIR__ . '/includes/ad-form.php'; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
