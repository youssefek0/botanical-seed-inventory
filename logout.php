<?php
/** POST logout.php — ends the manager session (CSRF protected). */
require 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
    set_flash('info', 'You have been signed out.');
}
header('Location: index.php');
exit;
