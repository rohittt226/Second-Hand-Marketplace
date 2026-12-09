<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = current_user_id();

/* ---------- POST actions: delete / change status ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? '');
    $adId   = (int) ($_POST['ad_id'] ?? 0);

    // Ownership check: only the owner's own row is ever touched
    $stmt = $pdo->prepare('SELECT id, image, status FROM ads WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$adId, $userId]);
    $ad = $stmt->fetch();

    if (!$ad) {
        flash('error', 'Advertisement not found, or you do not have permission to change it.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM ads WHERE id = ? AND user_id = ?')->execute([$adId, $userId]);
        delete_image_file($ad['image']);
        flash('success', 'Your ad has been deleted.');
    } elseif ($action === 'status') {
        $newStatus = $ad['status'] === 'Available' ? 'Sold' : 'Available';
        $pdo->prepare('UPDATE ads SET status = ? WHERE id = ? AND user_id = ?')->execute([$newStatus, $adId, $userId]);
        flash('success', $newStatus === 'Sold' ? 'Ad marked as sold.' : 'Ad is available again.');
    } else {
        flash('error', 'Unknown action.');
    }
    redirect('my-ads.php');
}

/* ---------- Fetch the user's ads ---------- */
$stmt = $pdo->prepare(
    "SELECT a.*, c.category_name,
            (SELECT COUNT(*) FROM messages m WHERE m.ad_id = a.id AND m.receiver_id = a.user_id) AS msg_count
     FROM ads a
     JOIN categories c ON c.id = a.category_id
     WHERE a.user_id = ?
     ORDER BY a.created_at DESC, a.id DESC"
);
$stmt->execute([$userId]);
$myAds = $stmt->fetchAll();

$total = count($myAds);
$available = $sold = $views = 0;
foreach ($myAds as $a) {
    if ($a['status'] === 'Available') { $available++; } else { $sold++; }
    $views += (int) $a['views'];
}

$pageTitle = 'My Advertisements';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div>
            <h1>My advertisements</h1>
            <p>Manage the ads you've posted, <?= e(explode(' ', current_user_name())[0]) ?>.</p>
        </div>
        <a href="post-ad.php" class="btn btn-accent btn-lg"><i class="fa-solid fa-plus"></i> Post new ad</a>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="stat-grid">
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-tags"></i></div><div><strong><?= $total ?></strong><span>Total ads</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-circle-check"></i></div><div><strong><?= $available ?></strong><span>Available</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-solid fa-handshake"></i></div><div><strong><?= $sold ?></strong><span>Sold</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fa-regular fa-eye"></i></div><div><strong><?= number_format($views) ?></strong><span>Total views</span></div></div>
        </div>

        <?php if (!$myAds): ?>
            <div class="empty-state">
                <div class="empty-state__icon"><i class="fa-solid fa-bullhorn"></i></div>
                <h3>You haven't posted any ads yet</h3>
                <p>Turn your unused items into cash. Posting an ad is free and takes just a few minutes.</p>
                <a href="post-ad.php" class="btn btn-accent btn-lg"><i class="fa-solid fa-plus"></i> Post your first ad</a>
            </div>
        <?php else: ?>
            <?php foreach ($myAds as $ad):
                $isSold = $ad['status'] === 'Sold'; ?>
                <article class="my-ad">
                    <a class="my-ad__thumb" href="ad-details.php?id=<?= (int) $ad['id'] ?>" aria-label="View <?= e($ad['title']) ?>">
                        <?= ad_image_html($ad) ?>
                    </a>

                    <div>
                        <h3 class="my-ad__title"><a href="ad-details.php?id=<?= (int) $ad['id'] ?>"><?= e($ad['title']) ?></a></h3>
                        <div class="my-ad__price"><?= e(format_price($ad['price'])) ?></div>
                        <div class="my-ad__meta">
                            <span class="status-pill <?= $isSold ? 'sold' : 'available' ?>"><?= e($ad['status']) ?></span>
                            <span><i class="fa-solid fa-layer-group"></i> <?= e($ad['category_name']) ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?= e($ad['location']) ?></span>
                            <span><i class="fa-regular fa-calendar"></i> <?= e(format_date($ad['created_at'])) ?></span>
                            <span><i class="fa-regular fa-eye"></i> <?= number_format((int) $ad['views']) ?> views</span>
                            <span><i class="fa-regular fa-comment"></i> <?= (int) $ad['msg_count'] ?> message<?= (int) $ad['msg_count'] === 1 ? '' : 's' ?></span>
                        </div>
                    </div>

                    <div class="my-ad__actions">
                        <a class="btn btn-light btn-sm" href="ad-details.php?id=<?= (int) $ad['id'] ?>"><i class="fa-regular fa-eye"></i> View</a>
                        <a class="btn btn-light btn-sm" href="edit-ad.php?id=<?= (int) $ad['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>

                        <form method="post" action="my-ads.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                            <button type="submit" class="btn btn-light btn-sm">
                                <?php if ($isSold): ?><i class="fa-solid fa-rotate-left"></i> Mark available<?php else: ?><i class="fa-solid fa-circle-check"></i> Mark as sold<?php endif; ?>
                            </button>
                        </form>

                        <form method="post" action="my-ads.php" data-confirm="Delete “<?= e($ad['title']) ?>”? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fa-regular fa-trash-can"></i> Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
