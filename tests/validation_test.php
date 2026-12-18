<?php
/**
 * Unit tests for includes/validation.php (no framework needed).
 * Run:  php tests/validation_test.php
 */
require __DIR__ . '/../includes/validation.php';

$passed = 0;
$failed = 0;

function check(string $label, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    printf("%s  %s\n", $ok ? 'PASS' : 'FAIL', $label);
}

$valid = ['name' => 'Sweet Basil', 'type' => 'Herb', 'category' => 'Culinary', 'quantity' => '12', 'date_added' => '2026-11-02'];

[$clean, $errors] = validate_seed($valid);
check('U01 valid record has no errors', $errors === []);
check('U02 quantity is cast to int', $clean['quantity'] === 12);
check('U03 surrounding spaces are trimmed', validate_seed(['name' => '  Basil  '] + $valid)[0]['name'] === 'Basil');

foreach (['name', 'type', 'category'] as $i => $f) {
    $e = validate_seed([$f => '   '] + $valid)[1];
    check(sprintf('U%02d blank %s is rejected', 4 + $i, $f), isset($e[$f]));
}

$badQty = ['' => 'blank', '-1' => 'negative', '2.5' => 'decimal', 'abc' => 'non-numeric', '1e3' => 'exponent', '1000001' => 'too large'];
$n = 7;
foreach ($badQty as $value => $label) {
    $e = validate_seed(['quantity' => (string)$value] + $valid)[1];
    check(sprintf('U%02d %s quantity "%s" is rejected', $n++, $label, $value), isset($e['quantity']));
}
check('U13 zero quantity is accepted', validate_seed(['quantity' => '0'] + $valid)[1] === []);

$badDates = ['' => 'blank', '2026-02-30' => 'impossible', '18/12/2026' => 'wrong format', '2999-01-01' => 'future'];
$n = 14;
foreach ($badDates as $value => $label) {
    $e = validate_seed(['date_added' => (string)$value] + $valid)[1];
    check(sprintf('U%02d %s date "%s" is rejected', $n++, $label, $value), isset($e['date_added']));
}
check('U18 name over 100 characters is rejected', isset(validate_seed(['name' => str_repeat('a', 101)] + $valid)[1]['name']));

check('U19 parse_id accepts "7"', parse_id('7') === 7);
check('U20 parse_id rejects "0", "-3", "abc", "1 OR 1=1"',
    parse_id('0') === null && parse_id('-3') === null && parse_id('abc') === null && parse_id('1 OR 1=1') === null);

printf("\n%d passed, %d failed\n", $passed, $failed);
exit($failed ? 1 : 0);
