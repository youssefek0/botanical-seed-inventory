<?php
/**
 * Pure validation helpers (no database, no output) so they can be unit tested.
 */

/**
 * Validates a seed record submitted by the Add or Edit form.
 *
 * @param array $input Raw $_POST data.
 * @return array{0: array, 1: array} [clean values, field => error message]
 */
function validate_seed(array $input): array
{
    $clean = [
        'name'       => trim((string)($input['name'] ?? '')),
        'type'       => trim((string)($input['type'] ?? '')),
        'category'   => trim((string)($input['category'] ?? '')),
        'quantity'   => trim((string)($input['quantity'] ?? '')),
        'date_added' => trim((string)($input['date_added'] ?? '')),
    ];
    $errors = [];

    foreach (['name' => 'Seed name', 'type' => 'Type', 'category' => 'Category'] as $field => $label) {
        if ($clean[$field] === '') {
            $errors[$field] = "$label is required.";
        } elseif (mb_strlen($clean[$field]) > 100) {
            $errors[$field] = "$label must be 100 characters or fewer.";
        }
    }

    // Quantity: whole number of seed packets, >= 0. Rejects blank, negative,
    // decimal ("2.5"), exponent ("1e3") and non-numeric ("abc") values.
    if ($clean['quantity'] === '') {
        $errors['quantity'] = 'Quantity is required.';
    } elseif (!preg_match('/^\d+$/', $clean['quantity'])) {
        $errors['quantity'] = 'Quantity must be a whole number of packets, 0 or more.';
    } elseif ((int)$clean['quantity'] > 1000000) {
        $errors['quantity'] = 'Quantity must be 1,000,000 packets or fewer.';
    } else {
        $clean['quantity'] = (int)$clean['quantity'];
    }

    // Date: a real calendar date in YYYY-MM-DD format, not in the future.
    if ($clean['date_added'] === '') {
        $errors['date_added'] = 'Date added is required.';
    } elseif (!is_valid_date($clean['date_added'])) {
        $errors['date_added'] = 'Date added must be a valid date (YYYY-MM-DD).';
    } elseif ($clean['date_added'] > date('Y-m-d')) {
        $errors['date_added'] = 'Date added cannot be in the future.';
    }

    return [$clean, $errors];
}

function is_valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

/** Returns a positive integer record ID, or null when the value is not one. */
function parse_id($value): ?int
{
    $value = (string)$value;
    return preg_match('/^[1-9]\d{0,9}$/', $value) ? (int)$value : null;
}
