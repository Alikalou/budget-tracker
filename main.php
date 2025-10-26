#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Pocket Budget Tracker — CLI (Milestone 1)
 *
 * Commands:
 *   php cli.php add --type=expense --amount=19.99 --category=food --note="Sandwich"
 *   php cli.php add --type=income  --amount=1500  --category=salary --note="Paycheck"
 *   php cli.php list
 *   php cli.php total
 *   php cli.php help
 * 
 * These are the basic commands to test the program.
 * 
 */

const STORAGE_DIR  = __DIR__ . DIRECTORY_SEPARATOR . 'storage';
const STORAGE_FILE = STORAGE_DIR . DIRECTORY_SEPARATOR . 'transactions.json';

main($argv, $argc);

/** Entry point */
function main(array $argv, int $argc): void
{
    if ($argc < 2) {
        usage(1, "No command provided.");
    }

    $command = strtolower($argv[1]);
    $opts    = parseOptions(array_slice($argv, 2));

    ensureStorage();

    switch ($command) {
        case 'add':
            cmdAdd($opts);
            break;
        case 'list':
            cmdList();
            break;
        case 'total':
            cmdTotal();
            break;
        case 'help':
        case '--help':
        case '-h':
            usage(0);
            break;
        default:
            usage(1, "Unknown command: $command");
    }
}

/** Print usage and exit */
function usage(int $exitCode = 0, string $msg = ''): void
{
    if ($msg !== '') {
        fwrite(STDERR, "Error: $msg\n\n");
    }
    echo <<<TXT
Pocket Budget Tracker (CLI)
Usage:
  php cli.php add --type=(income|expense) --amount=NUMBER --category=TEXT [--note=TEXT]
  php cli.php list
  php cli.php total
  php cli.php help

Examples:
  php cli.php add --type=expense --amount=19.99 --category=food --note="Sandwich"
  php cli.php add --type=income  --amount=1500  --category=salary --note="Paycheck"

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
                $out[$key] = '1'; // flag-like
            } else {
                $key = substr($arg, 2, $eq - 2);
                $val = substr($arg, $eq + 1);
                $out[$key] = $val;
            }
        } else {
            // ignore positional extras for this milestone
        }
    }
    return $out;
}

/** Make sure storage directory/file exist */
function ensureStorage(): void
{
    if (!is_dir(STORAGE_DIR) && !mkdir(STORAGE_DIR, 0775, true) && !is_dir(STORAGE_DIR)) {
        fwrite(STDERR, "Error: cannot create storage directory.\n");
        exit(1);
    }
    if (!file_exists(STORAGE_FILE)) {
        file_put_contents(STORAGE_FILE, "[]\n", LOCK_EX);
    }
}

/** Load all transactions as arrays */
function loadAll(): array
{
    $raw = @file_get_contents(STORAGE_FILE);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    return is_array($data) ? $data : [];
}

/** Save all transactions (atomic-ish) */
function saveAll(array $rows): void
{
    $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        fwrite(STDERR, "Error: could not encode JSON.\n");
        exit(1);
    }
    // Simple atomic write: tmp + rename
    $tmp = STORAGE_FILE . '.tmp';
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        fwrite(STDERR, "Error: could not write data.\n");
        exit(1);
    }
    if (!@rename($tmp, STORAGE_FILE)) {
        fwrite(STDERR, "Error: could not finalize write.\n");
        exit(1);
    }
}

/** Validate input for add; return [errors, cleaned] */
function validateInput(array $opts): array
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

    return [$errors, $clean];}

/** Command: add */
function cmdAdd(array $opts): void
{
    [$errors, $clean] = validateInput($opts);
    if ($errors) {
        fwrite(STDERR, "Cannot add transaction:\n");
        foreach ($errors as $k => $v) {
            fwrite(STDERR, "  - $k: $v\n");
        }
        exit(2);
    }

    $row = [
        'id'        => uniqid('tx_', true),
        'type'      => $clean['type'],
        'amount'    => $clean['amount'],
        'category'  => $clean['category'],
        'note'      => $clean['note'],
        'createdAt' => gmdate('c'), // ISO 8601, UTC
    ];

    $rows = loadAll();
    $rows[] = $row;
    saveAll($rows);

    echo "Added: {$row['type']} {$row['amount']} ({$row['category']})\n";
}

/** Command: list */
function cmdList(): void
{
    $rows = loadAll();
    if (!$rows) {
        echo "No transactions yet.\n";
        return;
    }

    // widths
    $wId = 8; $wType = 7; $wAmt = 10; $wCat = 12; $wNote = 20; $wDate = 20;

    echo str_pad('ID', $wId) . ' '
       . str_pad('TYPE', $wType) . ' '
       . str_pad('AMOUNT', $wAmt) . ' '
       . str_pad('CATEGORY', $wCat) . ' '
       . str_pad('NOTE', $wNote) . ' '
       . str_pad('CREATED (UTC)', $wDate) . "\n";

    echo str_repeat('-', $wId + $wType + $wAmt + $wCat + $wNote + $wDate + 5) . "\n";

    foreach ($rows as $r) {
        $shortId = substr($r['id'], 0, $wId - 1);
        $type    = $r['type'];
        $amount  = number_format((float)$r['amount'], 2, '.', '');
        $cat     = mb_strimwidth($r['category'], 0, $wCat - 1, '…', 'UTF-8');
        $note    = mb_strimwidth($r['note'] ?? '', 0, $wNote - 1, '…', 'UTF-8');
        $date    = substr($r['createdAt'], 0, 19);

        echo str_pad($shortId, $wId) . ' '
           . str_pad($type,    $wType) . ' '
           . str_pad($amount,  $wAmt)  . ' '
           . str_pad($cat,     $wCat)  . ' '
           . str_pad($note,    $wNote) . ' '
           . str_pad($date,    $wDate) . "\n";
    }
}

/** Command: total */
function cmdTotal(): void
{
    $rows = loadAll();
    $income = 0.0;
    $expense = 0.0;

    foreach ($rows as $r) {
        $amt = (float)$r['amount'];
        if (($r['type'] ?? '') === 'income') {
            $income += $amt;
        } elseif (($r['type'] ?? '') === 'expense') {
            $expense += $amt;
        }
    }
    $net = $income - $expense;

    echo "Income : " . number_format($income, 2)  . PHP_EOL;
    echo "Expense: " . number_format($expense, 2) . PHP_EOL;
    echo "Net    : " . number_format($net, 2)     . PHP_EOL;
}
