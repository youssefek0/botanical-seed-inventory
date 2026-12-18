<?php
/** Shared page header. Expects $pageTitle; uses auth helpers. */
$pageTitle = $pageTitle ?? 'Botanical Seed Inventory';
$user      = current_user();
$flash     = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> · Botanical Seed Inventory</title>
    <script>
        // Apply the saved theme before paint to avoid a light/dark flash.
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.setAttribute('data-bs-theme', 'dark');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Fira+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to inventory</a>
<header class="app-bar">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <a href="index.php" class="brand text-decoration-none">
            <i class="bi bi-flower1" aria-hidden="true"></i>
            <span>Botanical Seed Inventory</span>
        </a>
        <nav class="d-flex flex-wrap align-items-center gap-2" aria-label="Main">
            <button id="darkModeToggle" type="button" class="btn btn-ghost" aria-label="Switch to dark mode" aria-pressed="false">
                <i class="bi bi-moon" aria-hidden="true"></i>
            </button>
            <a href="export.php" class="btn btn-ghost"><i class="bi bi-download" aria-hidden="true"></i> Export CSV</a>
            <?php if ($user): ?>
                <span class="user-chip" title="Signed in"><i class="bi bi-person-badge" aria-hidden="true"></i> Signed in as <?= h($user['username']) ?></span>
                <form method="POST" action="logout.php" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost">Sign out</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn btn-ghost"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Manager sign in</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main" class="container py-4">
<?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="status">
        <?= h($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
