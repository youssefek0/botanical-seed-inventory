<?php
/**
 * J2 — Create or submit.
 * GET  add_seed.php  → empty form (manager only)
 * POST add_seed.php  → session + CSRF check, server-side validation, INSERT
 */
require 'config/db.php';
require 'includes/auth.php';
require 'includes/validation.php';

require_manager();

$errors = [];
$values = ['quantity' => '0', 'date_added' => date('Y-m-d')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$values, $errors] = validate_seed($_POST);

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO seeds (name, type, category, quantity, date_added) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$values['name'], $values['type'], $values['category'], $values['quantity'], $values['date_added']]);
        set_flash('success', "“{$values['name']}” was added to the inventory.");
        header('Location: index.php');
        exit;
    }
    http_response_code(422); // Unprocessable: shown with field-specific errors, nothing saved.
}

$pageTitle   = 'Add seed';
$submitLabel = 'Save seed';
$action      = 'add_seed.php';
require 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <a href="index.php" class="back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to inventory</a>
        <div class="panel mt-2">
            <h1 class="page-title h3 mb-3">Add a seed variety</h1>
            <?php require 'includes/seed_form.php'; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
