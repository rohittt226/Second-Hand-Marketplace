<?php
/**
 * Advertisement form partial (used by post-ad.php and edit-ad.php).
 *
 * Expects:
 *   $adValues   array  current field values
 *   $adErrors   array  field => message
 *   $isEdit     bool
 *   $categories array
 *   $currentImageUrl ?string  (edit mode only)
 *   $formAction string
 */
$adErrors = $adErrors ?? [];
$isEdit   = $isEdit ?? false;

function ad_field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="field-error server">' . e($errors[$key]) . '</div>' : '';
}
?>
<form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) MAX_IMAGE_SIZE ?>">

    <?php if (isset($adErrors['general'])): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span><?= e($adErrors['general']) ?></span></div>
    <?php endif; ?>

    <div class="form-group">
        <label for="title">Advertisement title <span class="req">*</span></label>
        <input class="form-control <?= isset($adErrors['title']) ? 'is-invalid' : '' ?>" type="text" id="title" name="title" maxlength="120" value="<?= e($adValues['title']) ?>" placeholder="e.g. iPhone 13 128GB – Excellent condition" data-rules="required|minlen:5|maxlen:120">
        <?= ad_field_error($adErrors, 'title') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="category_id">Category <span class="req">*</span></label>
            <select class="form-control <?= isset($adErrors['category_id']) ? 'is-invalid' : '' ?>" id="category_id" name="category_id" data-rules="required">
                <option value="">Select a category</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $adValues['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= ad_field_error($adErrors, 'category_id') ?>
        </div>
        <div class="form-group">
            <label for="price">Price (₹) <span class="req">*</span></label>
            <input class="form-control <?= isset($adErrors['price']) ? 'is-invalid' : '' ?>" type="number" id="price" name="price" min="1" max="99999999" step="any" value="<?= e($adValues['price']) ?>" placeholder="e.g. 15000" data-rules="required|price">
            <?= ad_field_error($adErrors, 'price') ?>
        </div>
    </div>

    <div class="form-group">
        <span class="label">Product condition <span class="req">*</span></span>
        <div class="radio-cards <?= isset($adErrors['item_condition']) ? 'is-invalid' : '' ?>">
            <?php foreach (AD_CONDITIONS as $i => $cond): ?>
                <label class="radio-card">
                    <input type="radio" name="item_condition" value="<?= e($cond) ?>" <?= $adValues['item_condition'] === $cond ? 'checked' : '' ?> <?= $i === 0 ? 'data-rules="required"' : 'data-rules="required"' ?>>
                    <span><?= e($cond) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?= ad_field_error($adErrors, 'item_condition') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="location">Location <span class="req">*</span></label>
            <div class="input-icon">
                <i class="fa-solid fa-location-dot lead-icon"></i>
                <input class="form-control <?= isset($adErrors['location']) ? 'is-invalid' : '' ?>" type="text" id="location" name="location" maxlength="100" value="<?= e($adValues['location']) ?>" placeholder="City, State" data-rules="required|minlen:2|maxlen:100">
            </div>
            <?= ad_field_error($adErrors, 'location') ?>
        </div>
        <div class="form-group">
            <label for="contact">Contact number <span class="req">*</span></label>
            <div class="input-icon">
                <i class="fa-solid fa-phone lead-icon"></i>
                <input class="form-control <?= isset($adErrors['contact']) ? 'is-invalid' : '' ?>" type="tel" id="contact" name="contact" inputmode="numeric" value="<?= e($adValues['contact']) ?>" placeholder="10-digit mobile number" data-rules="required|mobile">
            </div>
            <?= ad_field_error($adErrors, 'contact') ?>
        </div>
    </div>

    <div class="form-group">
        <label for="description">Description <span class="req">*</span></label>
        <textarea class="form-control <?= isset($adErrors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="7" placeholder="Describe the item: age, condition, accessories included, reason for selling…" data-rules="required|minlen:20|maxlen:3000" data-counter="3000"><?= e($adValues['description']) ?></textarea>
        <?= ad_field_error($adErrors, 'description') ?>
    </div>

    <?php if ($isEdit): ?>
        <div class="form-group">
            <label for="status">Status</label>
            <select class="form-control" id="status" name="status">
                <?php foreach (AD_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $adValues['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="form-group">
        <label for="image">Product image</label>

        <?php if ($isEdit && !empty($currentImageUrl)): ?>
            <div class="current-image">
                <img src="<?= e($currentImageUrl) ?>" alt="Current product image">
                <div>
                    <strong style="color:var(--ink)">Current image</strong>
                    <div class="field-hint" style="margin:2px 0 6px">Upload a new one below to replace it.</div>
                    <label class="checkbox"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>
                </div>
            </div>
        <?php endif; ?>

        <div class="dropzone">
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-rules="image">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <p><strong>Click to upload</strong> or drag &amp; drop an image here</p>
            <p>JPG, PNG, GIF or WEBP – max 5 MB</p>
        </div>
        <div class="image-preview" id="imagePreview"><img alt="Selected image preview"></div>
        <?= ad_field_error($adErrors, 'image') ?>
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px">
        <button type="submit" class="btn btn-primary btn-lg js-loading">
            <i class="fa-solid <?= $isEdit ? 'fa-floppy-disk' : 'fa-bullhorn' ?>"></i> <?= $isEdit ? 'Save changes' : 'Publish ad' ?>
        </button>
        <a href="<?= $isEdit ? 'my-ads.php' : 'listings.php' ?>" class="btn btn-light btn-lg">Cancel</a>
    </div>
</form>
