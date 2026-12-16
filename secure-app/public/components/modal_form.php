<?php
/**
 * Secure App - Modal Form Component
 * 
 * SECURE: CSRF token included, all outputs escaped
 */

// Expected variables:
// $modalId, $title, $formAction, $fields = [], $submitText = 'Simpan'
// $fields: ['name' => ['label', 'type', 'value', 'required', 'options', 'attributes']]
?>
<div class="modal fade" id="<?= e($modalId) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><?= e($title) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= e($formAction) ?>" method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <div class="modal-body">
                    <?php foreach ($fields as $name => $field): 
                        $label = $field[0] ?? ucfirst($name);
                        $type = $field[1] ?? 'text';
                        $value = e($field[2] ?? '');
                        $required = $field[3] ?? false;
                        $options = $field[4] ?? [];
                        $attributes = $field[5] ?? [];
                    ?>
                    <div class="mb-3">
                        <label class="form-label"><?= e($label) ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>
                        
                        <?php if ($type === 'select'): ?>
                            <select name="<?= e($name) ?>" class="form-select" <?= $required ? 'required' : '' ?>>
                                <option value="">-- Pilih --</option>
                                <?php foreach ($options as $optValue => $optLabel): ?>
                                    <option value="<?= e($optValue) ?>" <?= $value == $optValue ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($type === 'textarea'): ?>
                            <textarea name="<?= e($name) ?>" class="form-control" rows="3" <?= $required ? 'required' : '' ?>><?= e($field[2] ?? '') ?></textarea>
                        <?php elseif ($type === 'file'): ?>
                            <input type="file" name="<?= e($name) ?>" class="form-control" <?= $required ? 'required' : '' ?>>
                        <?php elseif ($type === 'hidden'): ?>
                            <input type="hidden" name="<?= e($name) ?>" value="<?= $value ?>">
                        <?php else: ?>
                            <input type="<?= e($type) ?>" name="<?= e($name) ?>" class="form-control" value="<?= $value ?>" <?= $required ? 'required' : '' ?>>
                        <?php endif; ?>
                        
                        <!-- Add custom attributes -->
                        <?php foreach ($attributes as $attr => $attrVal): ?>
                            <script>
                                document.querySelector('input[name="<?= e($name) ?>"], select[name="<?= e($name) ?>"], textarea[name="<?= e($name) ?>"]')?.setAttribute('<?= e($attr) ?>', '<?= e($attrVal) ?>');
                            </script>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><?= e($submitText) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>