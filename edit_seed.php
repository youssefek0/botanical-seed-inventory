<?php
/**
 * J3 — Review or update (manager only).
 * GET  edit_seed.php?id=<id>  → form pre-filled with the stored row
 * POST edit_seed.php?id=<id>  → session + CSRF, record exists, validation, UPDATE
 * Authorization is checked on BOTH requests.
 */
require 'config/db.php';
require 'includes/auth.php';
require 'includes/validation.php';

require_manager();

$id = parse_id($_GET['id'] ?? '');
$seed = null;
if ($id !== null) {
    $stmt = $pdo->prepare('SELECT id, name, type, category, quantity, date_added FROM seeds WHERE id = ?');
    $stmt->execute([$id]);
    $seed = $stmt->fetch();
}

if (!$seed) {
    http_response_code(404);
    $pageTitle = 'Seed not found';
    require 'includes/header.php';
    echo '<div class="empty-state"><i class="bi bi-question-circle" aria-hidden="true"></i>'
       . '<p class="fw-semibold mb-1">That seed record does not exist.</p>'
       . '<p class="small mb-0">It may have been deleted. <a href="index.php">Return to the inventory</a>.</p></div>';
    require 'includes/footer.php';
    exit;
}

$errors = [];
$values = $seed;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$values, $errors] = validate_seed($_POST);

    if (!$errors) {
        $update = $pdo->prepare(
            'UPDATE seeds SET name = ?, type = ?, category = ?, quantity = ?, date_added = ? WHERE id = ?'
        );
        $update->execute([$values['name'], $values['type'], $values['category'], $values['quantity'], $values['date_added'], $id]);
        $note = $values['quantity'] < LOW_STOCK_THRESHOLD ? ' It is now marked low stock.' : '';
        set_flash('success', "“{$values['name']}” was updated to {$values['quantity']} packets.$note");
        header('Location: index.php');
        exit;
    }
    http_response_code(422);
}

$pageTitle   = 'Edit seed';
$submitLabel = 'Update seed';
$action      = 'edit_seed.php?id=' . $id;
require 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <a href="index.php" class="back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to inventory</a>
        <div class="panel mt-2">
            <h1 class="page-title h3 mb-1">Edit <?= h($seed['name']) ?></h1>
            <p class="text-body-secondary small mb-3">Record #<?= (int)$seed['id'] ?> · currently <?= (int)$seed['quantity'] ?> packets</p>
            <?php require 'includes/seed_form.php'; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
