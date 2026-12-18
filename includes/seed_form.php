<?php
/**
 * Shared Add/Edit form. Expects $values, $errors, $submitLabel, $action.
 * Errors are shown next to each field and summarised at the top.
 */
$fields = [
    'name'       => ['Seed name', 'text',   'e.g. Sweet Basil (Genovese)'],
    'type'       => ['Type',      'text',   'e.g. Herb, Vegetable, Flower'],
    'category'   => ['Category',  'text',   'e.g. Culinary, Medicinal, Native'],
    'quantity'   => ['Quantity (seed packets)', 'number', 'Whole number, 0 or more'],
    'date_added' => ['Date added', 'date',  ''],
];
?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert" id="errorSummary" tabindex="-1">
        <strong>The seed was not saved.</strong> Please fix <?= count($errors) ?> field<?= count($errors) > 1 ? 's' : '' ?>:
        <ul class="mb-0">
            <?php foreach ($errors as $field => $msg): ?>
                <li><a href="#<?= h($field) ?>"><?= h($msg) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="<?= h($action) ?>" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($fields as $field => [$label, $inputType, $help]): $err = $errors[$field] ?? null; ?>
        <div class="mb-3">
            <label for="<?= $field ?>" class="form-label"><?= h($label) ?> <span class="text-body-secondary small">(required)</span></label>
            <input type="<?= $inputType ?>" id="<?= $field ?>" name="<?= $field ?>"
                   class="form-control<?= $err ? ' is-invalid' : '' ?>"
                   value="<?= h($values[$field] ?? '') ?>"
                   <?= $inputType === 'number' ? 'min="0" step="1" inputmode="numeric"' : '' ?>
                   <?= $inputType === 'date' ? 'max="' . date('Y-m-d') . '"' : 'maxlength="100"' ?>
                   aria-describedby="<?= $field ?>Help<?= $err ? " {$field}Error" : '' ?>"
                   <?= $err ? 'aria-invalid="true"' : '' ?> required>
            <?php if ($help): ?><div id="<?= $field ?>Help" class="form-text"><?= h($help) ?></div><?php endif; ?>
            <?php if ($err): ?><div id="<?= $field ?>Error" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
    <div class="d-flex justify-content-between gap-2 mt-4">
        <a href="index.php" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= h($submitLabel) ?></button>
    </div>
</form>
