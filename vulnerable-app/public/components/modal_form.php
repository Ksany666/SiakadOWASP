<?php
/**
 * Vulnerable App - Modal Form Component
 * 
 * INSECURE: No CSRF token, direct output of values
 */

// Expected variables:
// $modalId, $title, $formAction, $fields = [], $submitText = 'Simpan'
// $fields: ['name' => ['label', 'type', 'value', 'required', 'options']]
?>
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><?= $title ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= $formAction ?>" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php foreach ($fields as $name => $field): 
                        $label = $field[0] ?? ucfirst($name);
                        $type = $field[1] ?? 'text';
                        $value = $field[2] ?? '';
                        $required = $field[3] ?? false;
                        $options = $field[4] ?? [];
                    ?>
                    <div class="mb-3">
                        <label class="form-label"><?= $label ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>
                        
                        <?php if ($type === 'select'): ?>
                            <select name="<?= $name ?>" class="form-select" <?= $required ? 'required' : '' ?>>
                                <option value="">-- Pilih --</option>
                                <?php foreach ($options as $optValue => $optLabel): ?>
                                    <option value="<?= $optValue ?>" <?= $value == $optValue ? 'selected' : '' ?>><?= $optLabel ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($type === 'textarea'): ?>
                            <textarea name="<?= $name ?>" class="form-control" rows="3" <?= $required ? 'required' : '' ?>><?= $value ?></textarea>
                        <?php elseif ($type === 'file'): ?>
                            <input type="file" name="<?= $name ?>" class="form-control" <?= $required ? 'required' : '' ?>>
                        <?php elseif ($type === 'hidden'): ?>
                            <input type="hidden" name="<?= $name ?>" value="<?= $value ?>">
                        <?php else: ?>
                            <input type="<?= $type ?>" name="<?= $name ?>" class="form-control" value="<?= $value ?>" <?= $required ? 'required' : '' ?>>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><?= $submitText ?></button>
                </div>
            </form>
        </div>
    </div>
</div>