<?php
/**
 * Contact form partial - used by contact.php and about.php.
 * Expects $contactErrors (array) and $contactOld (array) to be defined.
 */
$contactErrors = $contactErrors ?? [];
$contactOld    = $contactOld ?? ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
?>
<form method="post" action="contact.php#contact-form" id="contact-form" data-validate>
    <?= csrf_field() ?>
    <?php if (isset($contactErrors['general'])): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span><?= e($contactErrors['general']) ?></span></div>
    <?php endif; ?>

    <div class="form-row">
        <div class="form-group">
            <label for="c_name">Your name <span class="req">*</span></label>
            <input class="form-control <?= isset($contactErrors['name']) ? 'is-invalid' : '' ?>" type="text" id="c_name" name="name" value="<?= e($contactOld['name']) ?>" placeholder="Full name" data-rules="required|minlen:2|maxlen:100">
            <?php if (isset($contactErrors['name'])): ?><div class="field-error server"><?= e($contactErrors['name']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="c_email">Email address <span class="req">*</span></label>
            <input class="form-control <?= isset($contactErrors['email']) ? 'is-invalid' : '' ?>" type="email" id="c_email" name="email" value="<?= e($contactOld['email']) ?>" placeholder="you@example.com" data-rules="required|email">
            <?php if (isset($contactErrors['email'])): ?><div class="field-error server"><?= e($contactErrors['email']) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="form-group">
        <label for="c_subject">Subject <span class="req">*</span></label>
        <input class="form-control <?= isset($contactErrors['subject']) ? 'is-invalid' : '' ?>" type="text" id="c_subject" name="subject" value="<?= e($contactOld['subject']) ?>" placeholder="How can we help?" data-rules="required|minlen:3|maxlen:150">
        <?php if (isset($contactErrors['subject'])): ?><div class="field-error server"><?= e($contactErrors['subject']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="c_message">Message <span class="req">*</span></label>
        <textarea class="form-control <?= isset($contactErrors['message']) ? 'is-invalid' : '' ?>" id="c_message" name="message" rows="6" placeholder="Write your message here…" data-rules="required|minlen:10|maxlen:2000" data-counter="2000"><?= e($contactOld['message']) ?></textarea>
        <?php if (isset($contactErrors['message'])): ?><div class="field-error server"><?= e($contactErrors['message']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-lg js-loading"><i class="fa-solid fa-paper-plane"></i> Send message</button>
</form>
