<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$me = current_user_id();

/** True when at least one message exists on this ad between the two users (either direction). */
function thread_exists(PDO $pdo, int $adId, int $a, int $b): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM messages
         WHERE ad_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
         LIMIT 1'
    );
    $stmt->execute([$adId, $a, $b, $b, $a]);
    return (bool) $stmt->fetchColumn();
}

/* ======================================================================
 * POST: send a new message or a reply
 * ==================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $adId    = (int) ($_POST['ad_id'] ?? 0);
    $otherIn = (int) ($_POST['other_id'] ?? 0);
    $text    = trim((string) ($_POST['message'] ?? ''));

    $stmt = $pdo->prepare('SELECT id, user_id, title FROM ads WHERE id = ? LIMIT 1');
    $stmt->execute([$adId]);
    $ad = $stmt->fetch();

    if (!$ad) {
        flash('error', 'That advertisement no longer exists.');
        redirect('messages.php');
    }

    // Work out who the receiver is - never trust a receiver id from the browser blindly
    if ($me === (int) $ad['user_id']) {
        // The seller can only reply to someone who already wrote to them about this ad
        if ($otherIn <= 0 || $otherIn === $me || !thread_exists($pdo, $adId, $me, $otherIn)) {
            flash('error', 'You can only reply to buyers who have messaged you.');
            redirect('messages.php');
        }
        $receiver = $otherIn;
    } else {
        $receiver = (int) $ad['user_id']; // buyers always write to the seller
    }

    $len = str_length($text);
    if ($len < 1 || $len > 1000) {
        flash('error', 'Your message must be between 1 and 1000 characters.');
        redirect($me === (int) $ad['user_id']
            ? 'messages.php?ad=' . $adId . '&with=' . $receiver
            : 'ad-details.php?id=' . $adId);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, ad_id, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$me, $receiver, $adId, $text]);
        flash('success', 'Message sent!');
    } catch (PDOException $ex) {
        flash('error', 'Your message could not be sent. Please try again.');
    }
    redirect('messages.php?ad=' . $adId . '&with=' . $receiver);
}

/* ======================================================================
 * GET: conversation view  (?ad=ID&with=USER_ID)
 * ==================================================================== */
$convAd   = (int) ($_GET['ad'] ?? 0);
$convWith = (int) ($_GET['with'] ?? 0);

if ($convAd > 0 && $convWith > 0 && $convWith !== $me) {
    $stmt = $pdo->prepare(
        'SELECT a.*, c.category_name FROM ads a JOIN categories c ON c.id = a.category_id WHERE a.id = ? LIMIT 1'
    );
    $stmt->execute([$convAd]);
    $ad = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT id, name FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$convWith]);
    $other = $stmt->fetch();

    // A user may open the conversation only if it already exists, or if they are a
    // buyer starting one with the seller of this ad.
    $allowed = $ad && $other && (
        thread_exists($pdo, $convAd, $me, $convWith)
        || ($me !== (int) $ad['user_id'] && $convWith === (int) $ad['user_id'])
    );

    if (!$allowed) {
        flash('error', 'Conversation not found.');
        redirect('messages.php');
    }

    // Mark everything the other person sent me in this thread as read
    $pdo->prepare('UPDATE messages SET is_read = 1 WHERE ad_id = ? AND sender_id = ? AND receiver_id = ? AND is_read = 0')
        ->execute([$convAd, $convWith, $me]);

    $stmt = $pdo->prepare(
        'SELECT m.*, s.name AS sender_name
         FROM messages m
         JOIN users s ON s.id = m.sender_id
         WHERE m.ad_id = ? AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
         ORDER BY m.created_at ASC, m.id ASC'
    );
    $stmt->execute([$convAd, $me, $convWith, $convWith, $me]);
    $thread = $stmt->fetchAll();

    $pageTitle = 'Chat with ' . $other['name'];
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container" style="padding:28px 20px 60px;max-width:860px">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="messages.php">Messages</a> <i class="fa-solid fa-chevron-right"></i>
            <span><?= e($other['name']) ?></span>
        </nav>

        <div class="chat-head">
            <div class="avatar"><?= e(strtoupper(mb_substr($other['name'], 0, 1, 'UTF-8'))) ?></div>
            <div>
                <strong style="color:var(--ink);display:block"><?= e($other['name']) ?></strong>
                <small class="text-muted"><?= $me === (int) $ad['user_id'] ? 'Interested buyer' : 'Seller' ?></small>
            </div>
            <a class="chat-head__ad" href="ad-details.php?id=<?= (int) $ad['id'] ?>">
                <span class="thumb"><?= ad_image_html($ad) ?></span>
                <div><strong><?= e($ad['title']) ?></strong><span><?= e(format_price($ad['price'])) ?></span></div>
            </a>
        </div>

        <div class="chat-body" id="chatBody">
            <?php if (!$thread): ?>
                <div class="chat-empty">
                    <i class="fa-regular fa-comments" style="font-size:2.2rem;margin-bottom:8px"></i>
                    <p>No messages yet. Say hello to <?= e(explode(' ', $other['name'])[0]) ?>!</p>
                </div>
            <?php endif; ?>

            <?php foreach ($thread as $m):
                $mine = (int) $m['sender_id'] === $me; ?>
                <div class="bubble <?= $mine ? 'me' : 'them' ?>">
                    <?= e($m['message']) ?>
                    <small>
                        <?= $mine ? 'You' : e($m['sender_name']) ?> · <?= e(format_datetime($m['created_at'])) ?>
                        <?php if ($mine): ?> · <?= $m['is_read'] ? '<i class="fa-solid fa-check-double"></i> Read' : '<i class="fa-solid fa-check"></i> Delivered' ?><?php endif; ?>
                    </small>
                </div>
            <?php endforeach; ?>
        </div>

        <form class="chat-form" method="post" action="messages.php" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="ad_id" value="<?= (int) $convAd ?>">
            <input type="hidden" name="other_id" value="<?= (int) $convWith ?>">
            <div class="form-group field-wrap" style="margin:0">
                <textarea class="form-control" name="message" rows="1" placeholder="Type your reply…" aria-label="Your reply" data-rules="required|maxlen:1000"></textarea>
            </div>
            <button type="submit" class="btn btn-primary js-loading"><i class="fa-solid fa-paper-plane"></i> <?= $thread ? 'Reply' : 'Send' ?></button>
        </form>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

/* ======================================================================
 * GET: inbox / sent lists
 * ==================================================================== */
$tab = (($_GET['tab'] ?? 'inbox') === 'sent') ? 'sent' : 'inbox';

if ($tab === 'inbox') {
    $whereCol = 'm.receiver_id';
} else {
    $whereCol = 'm.sender_id';
}

$stmt = $pdo->prepare(
    "SELECT m.*, s.name AS sender_name, r.name AS receiver_name, a.title AS ad_title
     FROM messages m
     JOIN users s ON s.id = m.sender_id
     JOIN users r ON r.id = m.receiver_id
     JOIN ads a   ON a.id = m.ad_id
     WHERE $whereCol = ?
     ORDER BY m.created_at DESC, m.id DESC
     LIMIT 100"
);
$stmt->execute([$me]);
$messages = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
$stmt->execute([$me]);
$unread = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ?');
$stmt->execute([$me]);
$sentTotal = (int) $stmt->fetchColumn();

$pageTitle = 'Messages';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1>Messages</h1>
        <p>Chat with buyers and sellers about your ads.</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:900px">
        <div class="msg-tabs">
            <a href="messages.php?tab=inbox" class="<?= $tab === 'inbox' ? 'active' : '' ?>">
                <i class="fa-solid fa-inbox"></i> Received
                <?php if ($unread > 0): ?><span class="badge-count"><?= $unread ?></span><?php endif; ?>
            </a>
            <a href="messages.php?tab=sent" class="<?= $tab === 'sent' ? 'active' : '' ?>">
                <i class="fa-solid fa-paper-plane"></i> Sent <small class="text-muted">(<?= $sentTotal ?>)</small>
            </a>
        </div>

        <?php if (!$messages): ?>
            <div class="empty-state">
                <div class="empty-state__icon"><i class="fa-regular fa-comments"></i></div>
                <?php if ($tab === 'inbox'): ?>
                    <h3>No messages received yet</h3>
                    <p>When a buyer messages you about one of your ads, it will show up here.</p>
                    <a href="my-ads.php" class="btn btn-primary">View my ads</a>
                <?php else: ?>
                    <h3>You haven't sent any messages</h3>
                    <p>Found something you like? Open an ad and send the seller a message.</p>
                    <a href="listings.php" class="btn btn-primary">Browse ads</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="msg-list">
                <?php foreach ($messages as $m):
                    $isInbox  = $tab === 'inbox';
                    $otherId  = $isInbox ? (int) $m['sender_id'] : (int) $m['receiver_id'];
                    $otherNm  = $isInbox ? $m['sender_name'] : $m['receiver_name'];
                    $isUnread = $isInbox && !$m['is_read']; ?>
                    <a class="msg-item <?= $isUnread ? 'unread' : '' ?>" href="messages.php?ad=<?= (int) $m['ad_id'] ?>&amp;with=<?= $otherId ?>">
                        <div class="avatar <?= $isInbox ? '' : 'avatar--alt' ?>"><?= e(strtoupper(mb_substr($otherNm, 0, 1, 'UTF-8'))) ?></div>
                        <div class="msg-item__body">
                            <div class="msg-item__top">
                                <span class="msg-item__who">
                                    <?= e($m['sender_name']) ?> <small><i class="fa-solid fa-arrow-right-long"></i></small> <?= e($m['receiver_name']) ?>
                                </span>
                                <span class="msg-item__time"><?= e(format_datetime($m['created_at'])) ?></span>
                            </div>
                            <div class="msg-item__ad"><i class="fa-solid fa-tag"></i> <?= e($m['ad_title']) ?></div>
                            <p class="msg-item__text"><?= e($m['message']) ?></p>
                            <div class="msg-item__status">
                                <?php if ($isInbox): ?>
                                    <?= $isUnread ? '<span class="pill pill-new">Unread</span>' : '<span class="pill pill-read">Read</span>' ?>
                                <?php else: ?>
                                    <?= $m['is_read'] ? '<span class="pill pill-seen"><i class="fa-solid fa-check-double"></i> Read by receiver</span>' : '<span class="pill pill-read"><i class="fa-solid fa-check"></i> Delivered</span>' ?>
                                <?php endif; ?>
                                <span class="text-muted"><i class="fa-solid fa-reply"></i> <?= $isInbox ? 'Open &amp; reply' : 'Open conversation' ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
