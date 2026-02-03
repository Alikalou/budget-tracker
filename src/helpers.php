<?php
declare(strict_types=1);

function usage(int $exitCode = 0, string $msg = ''): void
{
    if ($msg !== '') {
        fwrite(STDERR, "Error: $msg\n\n");
    }

    echo <<<TXT
Pocket Budget Tracker (CLI)
Usage:
  php main.php add --type=(income|expense) --amount=NUMBER --category=TEXT [--note=TEXT]
  php main.php list
  php main.php total
  php main.php help

Examples:
  php main.php add --type=expense --amount=19.99 --category=food --note="Sandwich"
  php main.php add --type=income  --amount=1500  --category=salary --note="Paycheck"

TXT;

    exit($exitCode);
}

/** Parse --k=v options into an associative array */
function parseOptions(array $args): array
{
    $out = [];
    foreach ($args as $arg) {
        if (str_starts_with($arg, '--')) {
            $eq = strpos($arg, '=');
            if ($eq === false) {
                $key = substr($arg, 2);
                $out[$key] = '1';
            } else {
                $key = substr($arg, 2, $eq - 2);
                $val = substr($arg, $eq + 1);
                $out[$key] = $val;
            }
        }
    }
    return $out;
}

/** Validate input for add; return [errors, cleaned] */
function validateAddInput(array $opts): array
{
    $errors = [];

    $type = strtolower(trim((string)($opts['type'] ?? '')));
    if ($type !== 'income' && $type !== 'expense') {
        $errors['type'] = "type must be 'income' or 'expense'.";
    }

    $amountRaw = trim((string)($opts['amount'] ?? ''));
    if ($amountRaw === '' || !is_numeric($amountRaw)) {
        $errors['amount'] = 'amount must be a number.';
    }
    $amount = (float)$amountRaw;
    if (($errors['amount'] ?? null) === null && $amount <= 0) {
        $errors['amount'] = 'amount must be > 0.';
    }

    $category = trim((string)($opts['category'] ?? ''));
    if ($category === '' || mb_strlen($category) > 30) {
        $errors['category'] = 'category is required (max 30 chars).';
    }

    $note = trim((string)($opts['note'] ?? ''));
    if (mb_strlen($note) > 120) {
        $errors['note'] = 'note is too long (max 120 chars).';
    }

    $clean = [
        'type'     => $type,
        'amount'   => $amount,
        'category' => $category,
        'note'     => $note,
    ];

    return [$errors, $clean];
}
