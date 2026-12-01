<?php

if (!isset($formAction, $formValues, $submitLabel)) {
    http_response_code(404);
    exit();
}

$isEdit = (bool) ($isEdit ?? false);
$currentImage = (string) ($currentImage ?? '');
$cancelUrl = (string) ($cancelUrl ?? 'product_list.php');
$selectedCategory = (string) ($formValues['category'] ?? '');
$selectedCondition = (string) ($formValues['product_condition'] ?? '');
$selectedAvailability = (string) ($formValues['availability'] ?? '');

?>
<form action="<?php echo e($formAction); ?>" method="post" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>

    <?php if ($isEdit): ?>
        <input type="hidden" name="product_id" value="<?php echo (int) ($formValues['id'] ?? 0); ?>">
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="product_name">Product Name</label>
            <input type="text"
                id="product_name"
                name="product_name"
                class="form-control"
                value="<?php echo e($formValues['product_name'] ?? ''); ?>"
                maxlength="100"
                required>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="category">Category</label>
            <select id="category" name="category" class="form-select" required>
                <option value="">Select category</option>
                <?php foreach (PRODUCT_CATEGORIES as $categoryOption): ?>
                    <option value="<?php echo e($categoryOption); ?>"
                        <?php echo $selectedCategory === $categoryOption ? 'selected' : ''; ?>>
                        <?php echo e($categoryOption); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="product_condition">Condition</label>
            <select id="product_condition" name="product_condition" class="form-select" required>
                <option value="">Select condition</option>
                <?php foreach (PRODUCT_CONDITIONS as $conditionOption): ?>
                    <option value="<?php echo e($conditionOption); ?>"
                        <?php echo $selectedCondition === $conditionOption ? 'selected' : ''; ?>>
                        <?php echo e($conditionOption); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="availability">Availability Status</label>
            <select id="availability" name="availability" class="form-select" required>
                <option value="">Select availability</option>
                <?php foreach (PRODUCT_AVAILABILITIES as $availabilityOption): ?>
                    <option value="<?php echo e($availabilityOption); ?>"
                        <?php echo $selectedAvailability === $availabilityOption ? 'selected' : ''; ?>>
                        <?php echo e($availabilityOption); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label" for="description">Product Description</label>
            <textarea id="description"
                name="description"
                class="form-control"
                rows="4"
                maxlength="5000"
                required><?php echo e($formValues['description'] ?? ''); ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="location">Pickup Location</label>
            <input type="text"
                id="location"
                name="location"
                class="form-control"
                value="<?php echo e($formValues['location'] ?? ''); ?>"
                maxlength="150"
                required>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="rent_per_day">Daily Price (optional)</label>
            <input type="number"
                id="rent_per_day"
                name="rent_per_day"
                class="form-control"
                value="<?php echo e((string) ($formValues['rent_per_day'] ?? '')); ?>"
                min="0"
                max="99999999.99"
                step="0.01">
            <div class="form-text">Leave blank if you do not want to set a price.</div>
        </div>

        <div class="col-12">
            <label class="form-label" for="image">Product Image</label>
            <input type="file"
                id="image"
                name="image"
                class="form-control"
                accept="image/jpeg,image/png,image/gif,image/webp"
                data-image-preview-input
                <?php echo $isEdit ? '' : 'required'; ?>>
            <div class="form-text">
                JPG, PNG, GIF, or WebP. Maximum 5 MB.
                <?php echo $isEdit ? 'Leave empty to keep the current image.' : ''; ?>
            </div>

            <?php if ($isEdit && $currentImage !== ''): ?>
                <div class="mt-2">
                    <span class="text-muted small d-block mb-1">Current image</span>
                    <img src="uploads/<?php echo e(basename($currentImage)); ?>"
                        alt="Current product image"
                        class="img-thumbnail product-image-preview">
                </div>
            <?php endif; ?>

            <img src=""
                alt="Selected image preview"
                class="img-thumbnail product-image-preview mt-2 d-none"
                data-image-preview>
        </div>
    </div>

    <input type="hidden" name="is_published" value="0">
    <div class="form-check my-3">
        <input type="checkbox"
            id="is_published"
            name="is_published"
            class="form-check-input"
            value="1"
            <?php echo (int) ($formValues['is_published'] ?? 1) === 1 ? 'checked' : ''; ?>>
        <label class="form-check-label" for="is_published">
            Publish this listing (visible in Browse)
        </label>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4"><?php echo e($submitLabel); ?></button>
        <a href="<?php echo e($cancelUrl); ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
