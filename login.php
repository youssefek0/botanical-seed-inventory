<?php
/** Manager sign in. Passwords are verified against password_hash() values. */
require 'config/db.php';
require 'includes/auth.php';

$next     = safe_next((string)($_GET['next'] ?? $_POST['next'] ?? 'index.php'));
$username = '';
$error    = '';

if (is_manager()) {
    header("Location: $next");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash']) && $user['role'] === 'manager') {
        session_regenerate_id(true); // prevent session fixation
        $_SESSION['user'] = ['id' => (int)$user['id'], 'username' => $user['username'], 'role' => $user['role']];
        unset($_SESSION['csrf_token']); // fresh token for the new session
        set_flash('success', "Signed in as {$user['username']}.");
        header("Location: $next");
        exit;
    }
    // Same message for unknown user and wrong password (no account enumeration).
    $error = 'Incorrect username or password.';
    http_response_code(401);
}

$pageTitle = 'Manager sign in';
require 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="panel mt-3">
            <h1 class="page-title h3 mb-1">Manager sign in</h1>
            <p class="text-body-secondary small mb-3">Only inventory managers can add, edit or delete seed records. Anyone can browse.</p>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="POST" action="login.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= h($next) ?>">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" name="username" class="form-control" autocomplete="username" value="<?= h($username) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Sign in</button>
            </form>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
