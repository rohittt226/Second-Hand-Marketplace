<?php
/**
 * ReMarket - shared helper functions
 */

const AD_CONDITIONS = ['New', 'Like New', 'Good', 'Fair'];
const AD_STATUSES   = ['Available', 'Sold'];

/* ----------------------------------------------------------------------
 * Output / navigation helpers
 * -------------------------------------------------------------------- */

/** Escape output for HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function str_length(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/* ----------------------------------------------------------------------
 * Flash messages (success / error notifications)
 * -------------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ----------------------------------------------------------------------
 * CSRF protection for every POST form
 * -------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        flash('error', 'Your session expired. Please try again.');
        redirect(basename($_SERVER['PHP_SELF']));
    }
}

/* ----------------------------------------------------------------------
 * Formatting helpers
 * -------------------------------------------------------------------- */

/** Rupee price with Indian digit grouping: 1,25,000 */
function format_price($price): string
{
    $n = (int) round((float) $price);
    $s = (string) $n;
    if (strlen($s) > 3) {
        $last3 = substr($s, -3);
        $rest  = substr($s, 0, -3);
        $rest  = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $s     = $rest . ',' . $last3;
    }
    return '₹' . $s;
}

function format_date(string $datetime): string
{
    return date('d M Y', strtotime($datetime));
}

function format_datetime(string $datetime): string
{
    return date('d M Y, h:i A', strtotime($datetime));
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'Just now';
    if ($diff < 3600)    return floor($diff / 60) . ' min ago';
    if ($diff < 86400)   return floor($diff / 3600) . ' hr ago';
    if ($diff < 2592000) {
        $d = (int) floor($diff / 86400);
        return $d . ' day' . ($d > 1 ? 's' : '') . ' ago';
    }
    return format_date($datetime);
}

/** Strip spaces/dashes and a leading +91 / 91 / 0 from an Indian mobile number. */
function clean_mobile(string $mobile): string
{
    $mobile = preg_replace('/[\s\-()]/', '', $mobile);
    return preg_replace('/^(\+91|91|0)(?=\d{10}$)/', '', $mobile);
}

function is_valid_mobile(string $mobile): bool
{
    return (bool) preg_match('/^[6-9]\d{9}$/', $mobile);
}

function mask_mobile(string $mobile): string
{
    return strlen($mobile) >= 10 ? substr($mobile, 0, 2) . 'XXXXXX' . substr($mobile, -2) : 'XXXXXXXXXX';
}

/* ----------------------------------------------------------------------
 * Categories
 * -------------------------------------------------------------------- */

function get_categories(PDO $pdo): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT id, category_name FROM categories ORDER BY id')->fetchAll();
    }
    return $cache;
}

/**
 * Icon, colour hue and a representative photo for each category.
 * Photos come from Wikimedia Commons (freely licensed) - see commons_url().
 * To change a photo, just replace the file name below.
 */
function category_meta(string $name): array
{
    $map = [
        'Electronics'     => ['icon' => 'fa-laptop',               'hue' => 215, 'photo' => 'Dell_Inspiron_7472.jpg'],
        'Mobiles'         => ['icon' => 'fa-mobile-screen-button', 'hue' => 262, 'photo' => 'IPhone_13.jpg'],
        'Vehicles'        => ['icon' => 'fa-car-side',             'hue' => 8,   'photo' => 'Honda_Activa_6G.jpg'],
        'Furniture'       => ['icon' => 'fa-couch',                'hue' => 28,  'photo' => 'Couch-furniture-living-room-sofa_(24300293356).jpg'],
        'Books'           => ['icon' => 'fa-book-open',            'hue' => 152, 'photo' => 'Stack_of_school_books_on_top_of_a_table.jpg'],
        'Fashion'         => ['icon' => 'fa-shirt',                'hue' => 330, 'photo' => 'Denim_jacket.jpg'],
        'Sports'          => ['icon' => 'fa-basketball',           'hue' => 18,  'photo' => 'Hybrid-bicycle-1.jpg'],
        'Home Appliances' => ['icon' => 'fa-blender',              'hue' => 190, 'photo' => 'LG_refrigerator.jpg'],
        'Other'           => ['icon' => 'fa-box-open',             'hue' => 45,  'photo' => 'Ovation_acoustic_guitar.jpg'],
    ];
    return $map[$name] ?? ['icon' => 'fa-tag', 'hue' => 170, 'photo' => null];
}

/* ----------------------------------------------------------------------
 * Ads: images, cards, validation
 * -------------------------------------------------------------------- */

/** Wikimedia Commons image URL for a file name (resized server-side to $width px). */
function commons_url(string $file, int $width = 720): string
{
    return 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode($file) . '?width=' . $width;
}

/** Link to the Commons description page (author + licence) of a file. */
function commons_page_url(string $file): string
{
    return 'https://commons.wikimedia.org/wiki/File:' . rawurlencode($file);
}

/** True when the stored image value points to a Wikimedia Commons sample photo. */
function is_commons_image(?string $image): bool
{
    return is_string($image) && strpos($image, 'commons:') === 0;
}

/**
 * Public URL of an ad image, or null when there is none.
 *  - "commons:File_name.jpg"  -> sample photo hosted on Wikimedia Commons
 *  - "https://..."            -> external image
 *  - anything else            -> file uploaded by a user into /uploads (must exist)
 */
function ad_image_url(?string $image, int $width = 720): ?string
{
    if (!$image) {
        return null;
    }
    if (is_commons_image($image)) {
        return commons_url(substr($image, 8), $width);
    }
    if (preg_match('#^https://#i', $image)) {
        return $image;
    }
    $file = basename($image);
    return is_file(UPLOAD_DIR . $file) ? 'uploads/' . rawurlencode($file) : null;
}

/**
 * Image markup for an ad. When there is no photo (or it fails to load - see script.js)
 * a neat category-coloured placeholder is shown instead.
 */
function ad_image_html(array $ad, string $class = '', int $width = 720): string
{
    $meta = category_meta($ad['category_name'] ?? '');
    $url  = ad_image_url($ad['image'] ?? null, $width);
    if ($url) {
        return '<img class="' . e($class) . '" src="' . e($url) . '" alt="' . e($ad['title']) . '" loading="lazy" decoding="async"'
            . ' data-fallback-icon="' . e($meta['icon']) . '" data-fallback-hue="' . (int) $meta['hue'] . '">';
    }
    return '<div class="ph ' . e($class) . '" style="--h:' . (int) $meta['hue'] . '" role="img" aria-label="No photo available"><i class="fa-solid ' . e($meta['icon']) . '"></i></div>';
}

/** Render a product card used on home, listings and "similar ads" sections. */
function render_ad_card(array $ad): void
{
    $id    = (int) $ad['id'];
    $isNew = (time() - strtotime($ad['created_at'])) < 3 * 86400;
    ?>
    <article class="ad-card">
        <div class="ad-card__media">
            <?= ad_image_html($ad) ?>
            <?php if (!empty($ad['is_featured'])): ?>
                <span class="tag tag-featured"><i class="fa-solid fa-star"></i> Featured</span>
            <?php elseif ($isNew): ?>
                <span class="tag tag-new">New</span>
            <?php endif; ?>
            <?php if (($ad['status'] ?? '') === 'Sold'): ?>
                <span class="sold-overlay">SOLD</span>
            <?php endif; ?>
            <button type="button" class="fav-btn" data-fav-id="<?= $id ?>" aria-pressed="false" aria-label="Save this ad to favourites" title="Save to favourites">
                <i class="fa-regular fa-heart"></i>
            </button>
        </div>
        <div class="ad-card__body">
            <div class="ad-card__row">
                <div class="ad-card__price"><?= e(format_price($ad['price'])) ?></div>
                <span class="cond cond-<?= e(strtolower(str_replace(' ', '-', $ad['item_condition']))) ?>"><?= e($ad['item_condition']) ?></span>
            </div>
            <h3 class="ad-card__title"><a class="ad-card__link" href="ad-details.php?id=<?= $id ?>"><?= e($ad['title']) ?></a></h3>
            <p class="ad-card__desc"><?= e(mb_strimwidth($ad['description'], 0, 100, '…', 'UTF-8')) ?></p>
            <div class="ad-card__meta">
                <span class="ad-card__loc"><i class="fa-solid fa-location-dot"></i> <?= e($ad['location']) ?></span>
                <span title="<?= e(format_date($ad['created_at'])) ?>"><i class="fa-regular fa-clock"></i> <?= e(time_ago($ad['created_at'])) ?></span>
            </div>
        </div>
    </article>
    <?php
}

/**
 * Server-side validation shared by post-ad.php and edit-ad.php.
 * Returns [errors[], cleanData[]].
 */
function validate_ad_input(array $in, array $categoryIds): array
{
    $errors = [];
    $d = [
        'title'          => trim((string) ($in['title'] ?? '')),
        'description'    => trim((string) ($in['description'] ?? '')),
        'category_id'    => (int) ($in['category_id'] ?? 0),
        'price'          => trim((string) ($in['price'] ?? '')),
        'item_condition' => (string) ($in['item_condition'] ?? ''),
        'location'       => trim((string) ($in['location'] ?? '')),
        'contact'        => clean_mobile(trim((string) ($in['contact'] ?? ''))),
    ];

    $len = str_length($d['title']);
    if ($len < 5 || $len > 120) {
        $errors['title'] = 'Title must be between 5 and 120 characters.';
    }

    $len = str_length($d['description']);
    if ($len < 20 || $len > 3000) {
        $errors['description'] = 'Description must be between 20 and 3000 characters.';
    }

    if (!in_array($d['category_id'], $categoryIds, true)) {
        $errors['category_id'] = 'Please choose a valid category.';
    }

    if ($d['price'] === '' || !is_numeric($d['price']) || (float) $d['price'] <= 0 || (float) $d['price'] > 99999999) {
        $errors['price'] = 'Enter a valid price greater than 0.';
    } else {
        $d['price'] = round((float) $d['price'], 2);
    }

    if (!in_array($d['item_condition'], AD_CONDITIONS, true)) {
        $errors['item_condition'] = 'Please select the product condition.';
    }

    $len = str_length($d['location']);
    if ($len < 2 || $len > 100) {
        $errors['location'] = 'Location must be between 2 and 100 characters.';
    }

    if (!is_valid_mobile($d['contact'])) {
        $errors['contact'] = 'Enter a valid 10-digit mobile number.';
    }

    return [$errors, $d];
}

/* ----------------------------------------------------------------------
 * Image upload handling
 * -------------------------------------------------------------------- */

/**
 * Validate and store an uploaded image.
 * Returns the stored file name, or null. When null and $error is set, the upload failed.
 */
function handle_image_upload(array $file, ?string &$error): ?string
{
    $error = null;

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // nothing uploaded
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $error = 'Image is too large. Maximum allowed size is 5 MB.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Image upload failed. Please try again.';
        return null;
    }
    if ($file['size'] > MAX_IMAGE_SIZE) {
        $error = 'Image is too large. Maximum allowed size is 5 MB.';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $error = 'Invalid upload.';
        return null;
    }

    // Verify the real content type (never trust the file name or browser MIME type)
    $info = @getimagesize($file['tmp_name']);
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($allowed[$info[2]])) {
        $error = 'Only JPG, PNG, GIF or WEBP images are allowed.';
        return null;
    }
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            $error = 'Only JPG, PNG, GIF or WEBP images are allowed.';
            return null;
        }
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        $error = 'Upload folder is missing and could not be created.';
        return null;
    }

    // Random file name - the original name is discarded
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        $error = 'Could not save the image. Check permissions of the uploads folder.';
        return null;
    }
    return $name;
}

function delete_image_file(?string $name): void
{
    if (!$name || is_commons_image($name) || preg_match('#^https?://#i', $name)) {
        return; // only files that live in /uploads are ever deleted
    }
    $path = UPLOAD_DIR . basename($name);
    if (is_file($path)) {
        @unlink($path);
    }
}

/* ----------------------------------------------------------------------
 * Cookies: recently viewed ads + last browsed category
 * -------------------------------------------------------------------- */

function set_site_cookie(string $name, string $value, int $days = 30): void
{
    setcookie($name, $value, [
        'expires'  => time() + $days * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[$name] = $value;
}

function clear_site_cookie(string $name): void
{
    setcookie($name, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    unset($_COOKIE[$name]);
}

/** IDs of the ads this visitor looked at most recently (newest first). */
function get_recent_ad_ids(): array
{
    $raw = $_COOKIE['recent_ads'] ?? '';
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $ids = array_filter(array_map('intval', explode(',', $raw)), function ($v) {
        return $v > 0;
    });
    return array_values(array_unique($ids));
}

function add_recent_ad(int $adId): void
{
    $ids = array_diff(get_recent_ad_ids(), [$adId]);
    array_unshift($ids, $adId);
    $ids = array_slice($ids, 0, 8);
    set_site_cookie('recent_ads', implode(',', $ids));
}
