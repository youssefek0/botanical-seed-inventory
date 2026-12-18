<?php
/** POST delete_seed.php (manager only, CSRF protected). */
require 'config/db.php';
require 'includes/auth.php';
require 'includes/validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('405 Method Not Allowed');
}

require_manager();
verify_csrf();

$id = parse_id($_POST['id'] ?? '');
if ($id === null) {
    set_flash('warning', 'No seed was deleted: the record ID was invalid.');
} else {
    $stmt = $pdo->prepare('DELETE FROM seeds WHERE id = ?');
    $stmt->execute([$id]);
    set_flash($stmt->rowCount() ? 'success' : 'warning',
        $stmt->rowCount() ? 'The seed record was deleted.' : 'That seed record no longer exists.');
}
header('Location: index.php');
exit;
