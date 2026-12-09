<?php
/**
 * ReMarket - one-click "add sample photos" updater.
 *
 * Open  http://localhost/ReMarket/apply-sample-images.php  once in your browser.
 * It gives the 18 demo ads realistic photos (hosted on Wikimedia Commons) using the
 * same MySQL connection the website uses. It never touches ads you posted yourself.
 *
 *   ?force=1   also replaces photos that were already set on the demo ads.
 *
 * To use a different photo for a demo ad, change its file name below
 * (copy the name from the commons.wikimedia.org "File:" page) and run this page again with ?force=1.
 * DELETE THIS FILE when you are done.
 */
require_once __DIR__ . '/includes/auth.php';

$photos = [
    1 => 'IPhone_13.jpg',
    2 => 'Dell_Inspiron_7472.jpg',
    3 => 'Honda_Activa_6G.jpg',
    4 => 'Couch-furniture-living-room-sofa_(24300293356).jpg',
    5 => 'Stack_of_school_books_on_top_of_a_table.jpg',
    6 => 'Denim_jacket.jpg',
    7 => 'Hybrid-bicycle-1.jpg',
    8 => 'LG_refrigerator.jpg',
    9 => 'Sony_MDR-7506_headphones.jpg',
    10 => 'Galaxy_S21.jpg',
    11 => 'Desk.jpg',
    12 => 'Yonex_Nanoray_10.jpg',
    13 => 'Front_loader_Washing_machine.jpg',
    14 => 'Royal_Enfield_Classic_350_(2017_Model_Year).jpg',
    15 => 'Harry_Potter_british_books.jpg',
    16 => 'Leather_boot.jpg',
    17 => 'Ovation_acoustic_guitar.jpg',
    18 => 'Android_Smartphone.jpg'
];

// Demo ads whose title/description must match their new photo
$retitle = [
    9  => ['Sony WH-1000XM4 Wireless Noise Cancelling Headphones', 'Sony MDR-7506 Professional Studio Headphones',
           'Sony MDR-7506 studio monitor headphones in black. Crisp, detailed sound and a foldable design. Ear pads are in great shape. Includes the carry pouch and a 6.3mm adapter. Purchased last year with bill.'],
    18 => ['OnePlus Nord CE 3 Lite - Sold Out Demo Listing', 'Android Smartphone 8GB/128GB - Sold',
           'This listing is marked as sold and is here to demonstrate the Sold status on the My Ads page.'],
];

$force   = !empty($_GET['force']);
$updated = 0;
$skipped = 0;

foreach ($photos as $id => $file) {
    $sql = 'UPDATE ads SET image = ? WHERE id = ?' . ($force ? '' : ' AND (image IS NULL OR image = \'\')');
    $st  = $pdo->prepare($sql);
    $st->execute(['commons:' . $file, $id]);
    $st->rowCount() > 0 ? $updated++ : $skipped++;
}
foreach ($retitle as $id => [$oldTitle, $newTitle, $newDesc]) {
    $pdo->prepare('UPDATE ads SET title = ?, description = ? WHERE id = ? AND title = ?')->execute([$newTitle, $newDesc, $id, $oldTitle]);
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Sample photos</title>
<meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:0 20px;line-height:1.6">
<h2>Sample photos applied</h2>
<p><strong><?= $updated ?></strong> demo ad(s) updated, <strong><?= $skipped ?></strong> skipped (already had a photo or do not exist).</p>
<p><a href="index.php">Open the home page</a> &middot; <a href="listings.php">Browse ads</a></p>
<p style="color:#b45309">For safety, delete <code>apply-sample-images.php</code> from the ReMarket folder now.</p>
</body></html>
