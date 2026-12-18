<?php
/** GET export.php → downloads the whole inventory as an Excel-compatible CSV. */
require 'config/db.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="botanical_seed_inventory_' . date('Y-m-d_H-i-s') . '.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly

fputcsv($output, ['ID', 'Name', 'Type', 'Category', 'Quantity (packets)', 'Low stock', 'Date Added']);

$stmt = $pdo->query('SELECT id, name, type, category, quantity, date_added FROM seeds ORDER BY name');
foreach ($stmt as $row) {
    // Neutralise spreadsheet formulas (CSV injection) in text cells.
    foreach (['name', 'type', 'category'] as $col) {
        if (preg_match('/^[=+\-@\t\r]/', $row[$col])) {
            $row[$col] = "'" . $row[$col];
        }
    }
    fputcsv($output, [
        $row['id'], $row['name'], $row['type'], $row['category'], $row['quantity'],
        $row['quantity'] < LOW_STOCK_THRESHOLD ? 'Yes' : 'No', $row['date_added'],
    ]);
}
fclose($output);
exit;
