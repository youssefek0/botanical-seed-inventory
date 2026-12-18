<?php
/**
 * J1 — Browse or discover.
 * GET index.php?search=basil&type=Herb&category=Culinary
 * The server validates the query parameters and runs a prepared statement.
 */
require 'config/db.php';
require 'includes/auth.php';

// ---- Validate query parameters -------------------------------------------
$search   = trim((string)($_GET['search'] ?? ''));
$type     = trim((string)($_GET['type'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$queryNote = '';

if (mb_strlen($search) > 100) {
    $search    = mb_substr($search, 0, 100);
    $queryNote = 'Search text was shortened to 100 characters.';
}

// Filter options come from the database; unknown values are ignored.
$types      = $pdo->query('SELECT DISTINCT type FROM seeds ORDER BY type')->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query('SELECT DISTINCT category FROM seeds ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
if ($type !== '' && !in_array($type, $types, true))             { $type = '';     $queryNote = 'Unknown type filter was ignored.'; }
if ($category !== '' && !in_array($category, $categories, true)) { $category = ''; $queryNote = 'Unknown category filter was ignored.'; }

// ---- Build the filtered query (prepared statement, no string concatenation of input)
$where  = [];
$params = [];
if ($search !== '') {
    $where[] = '(name LIKE :s1 OR type LIKE :s2 OR category LIKE :s3)';
    $like    = '%' . addcslashes($search, '%_\\') . '%';
    $params[':s1'] = $params[':s2'] = $params[':s3'] = $like;
}
if ($type !== '')     { $where[] = 'type = :type';         $params[':type'] = $type; }
if ($category !== '') { $where[] = 'category = :category'; $params[':category'] = $category; }

$sql  = 'SELECT id, name, type, category, quantity, date_added FROM seeds'
      . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
      . ' ORDER BY date_added DESC, id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$seeds = $stmt->fetchAll();

$isFiltered = $search !== '' || $type !== '' || $category !== '';

// ---- Dashboard figures (whole collection) --------------------------------
$lowStmt = $pdo->prepare('SELECT COUNT(*) FROM seeds WHERE quantity < ?');
$lowStmt->execute([LOW_STOCK_THRESHOLD]);
$total     = (int)$pdo->query('SELECT COUNT(*) FROM seeds')->fetchColumn();
$packets   = (int)$pdo->query('SELECT COALESCE(SUM(quantity),0) FROM seeds')->fetchColumn();
$low_stock = (int)$lowStmt->fetchColumn();
$chart     = $pdo->query('SELECT category, SUM(quantity) AS total FROM seeds GROUP BY category ORDER BY category')->fetchAll();

$pageTitle = 'Inventory';
$withChart = true;
require 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Seed collection</h1>
        <p class="text-body-secondary mb-0">Varieties, packet counts and low-stock indicators for the garden's seed bank.</p>
    </div>
    <?php if (is_manager()): ?>
        <a href="add_seed.php" class="btn btn-primary btn-lg"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add seed</a>
    <?php endif; ?>
</div>

<?php if ($low_stock > 0): ?>
    <div class="alert alert-lowstock d-flex gap-2 align-items-start" role="status">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <div><strong><?= $low_stock ?> variet<?= $low_stock === 1 ? 'y is' : 'ies are' ?> low on stock</strong>
            (fewer than <?= LOW_STOCK_THRESHOLD ?> packets). Rows are marked <span class="badge badge-low">Low stock</span>.</div>
    </div>
<?php endif; ?>

<section class="row g-3 mb-4" aria-label="Summary">
    <div class="col-sm-4"><div class="stat-card"><span class="stat-label">Seed varieties</span><span class="stat-value" data-testid="total"><?= $total ?></span></div></div>
    <div class="col-sm-4"><div class="stat-card"><span class="stat-label">Packets in stock</span><span class="stat-value"><?= number_format($packets) ?></span></div></div>
    <div class="col-sm-4"><div class="stat-card stat-card--low"><span class="stat-label">Low-stock varieties</span><span class="stat-value" data-testid="low"><?= $low_stock ?></span></div></div>
</section>

<section class="panel mb-4" aria-labelledby="chartTitle">
    <h2 id="chartTitle" class="panel-title">Packets by category</h2>
    <div class="chart-box">
        <canvas id="inventoryChart" role="img" aria-label="Bar chart of seed packets per category"
                data-chart="<?= h(json_encode($chart)) ?>"></canvas>
    </div>
    <ul class="visually-hidden">
        <?php foreach ($chart as $c): ?><li><?= h($c['category']) ?>: <?= (int)$c['total'] ?> packets</li><?php endforeach; ?>
    </ul>
</section>

<section class="panel" aria-labelledby="listTitle">
    <h2 id="listTitle" class="panel-title">Inventory</h2>

    <form method="GET" action="index.php" class="row g-2 align-items-end mb-3" role="search">
        <div class="col-md-5">
            <label for="search" class="form-label">Search name, type or category</label>
            <input type="search" id="search" name="search" class="form-control" maxlength="100"
                   value="<?= h($search) ?>" placeholder="e.g. basil">
        </div>
        <div class="col-6 col-md-2">
            <label for="type" class="form-label">Type</label>
            <select id="type" name="type" class="form-select">
                <option value="">All types</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= h($t) ?>" <?= $t === $type ? 'selected' : '' ?>><?= h($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="category" class="form-label">Category</label>
            <select id="category" name="category" class="form-select">
                <option value="">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= h($c) ?>" <?= $c === $category ? 'selected' : '' ?>><?= h($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
            <?php if ($isFiltered): ?><a href="index.php" class="btn btn-ghost">Clear</a><?php endif; ?>
        </div>
    </form>

    <?php if ($queryNote): ?><p class="small text-body-secondary"><?= h($queryNote) ?></p><?php endif; ?>

    <p class="small text-body-secondary mb-2" aria-live="polite" data-testid="result-count">
        Showing <?= count($seeds) ?> of <?= $total ?> varieties<?= $isFiltered ? ' matching your filters' : '' ?>.
    </p>

    <?php if (!$seeds): ?>
        <div class="empty-state" data-testid="no-results">
            <i class="bi bi-search" aria-hidden="true"></i>
            <p class="mb-1 fw-semibold">No seeds match <?= $search !== '' ? '“' . h($search) . '”' : 'these filters' ?>.</p>
            <p class="mb-0 small">Check the spelling or <a href="index.php">clear the filters</a> to see the full collection.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle seed-table" id="seedTable">
                <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Type</th>
                    <th scope="col">Category</th>
                    <th scope="col" class="text-end">Packets</th>
                    <th scope="col">Date added</th>
                    <?php if (is_manager()): ?><th scope="col" class="text-end">Actions</th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($seeds as $seed): $low = $seed['quantity'] < LOW_STOCK_THRESHOLD; ?>
                    <tr class="<?= $low ? 'row-low' : '' ?>" data-id="<?= (int)$seed['id'] ?>">
                        <th scope="row" class="fw-semibold"><?= h($seed['name']) ?></th>
                        <td data-label="Type"><?= h($seed['type']) ?></td>
                        <td data-label="Category"><?= h($seed['category']) ?></td>
                        <td class="text-end num" data-label="Packets">
                            <span class="qty"><?= (int)$seed['quantity'] ?><?php if ($low): ?> <span class="badge badge-low ms-1">Low stock</span><?php endif; ?></span>
                        </td>
                        <td data-label="Date added"><?= h(date('d M Y', strtotime($seed['date_added']))) ?></td>
                        <?php if (is_manager()): ?>
                        <td class="text-end text-nowrap actions-cell">
                            <a href="edit_seed.php?id=<?= (int)$seed['id'] ?>" class="btn btn-sm btn-ghost" aria-label="Edit <?= h($seed['name']) ?>">
                                <i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                            <form method="POST" action="delete_seed.php" class="d-inline delete-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$seed['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-ghost-danger" data-name="<?= h($seed['name']) ?>" aria-label="Delete <?= h($seed['name']) ?>">
                                    <i class="bi bi-trash" aria-hidden="true"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
