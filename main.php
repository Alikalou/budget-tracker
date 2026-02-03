#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/src/helpers.php';
require __DIR__ . '/src/Transaction.php';
require __DIR__ . '/src/TransactionStore.php';
require __DIR__ . '/src/Commands.php';

const STORAGE_DIR  = __DIR__ . DIRECTORY_SEPARATOR . 'storage';
const STORAGE_FILE = STORAGE_DIR . DIRECTORY_SEPARATOR . 'transactions.json';

main($argv, $argc);

function main(array $argv, int $argc): void
{
    if ($argc < 2) {
        usage(1, "No command provided.");
    }

    $command = strtolower($argv[1]);
    $opts    = parseOptions(array_slice($argv, 2));

    $store = new TransactionStore(STORAGE_DIR, STORAGE_FILE);
    $store->ensureStorage();

    $cmd = new Commands($store);

    switch ($command) {
        case 'add':
            $cmd->add($opts);
            break;
        case 'list':
            $cmd->list();
            break;
        case 'total':
            $cmd->total();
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
