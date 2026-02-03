<?php
declare(strict_types=1);

final class Commands
{
    public function __construct(private TransactionStore $store) {}

    public function add(array $opts): void
    {
        [$errors, $clean] = validateAddInput($opts);
        if ($errors) {
            fwrite(STDERR, "Cannot add transaction:\n");
            foreach ($errors as $k => $v) {
                fwrite(STDERR, "  - $k: $v\n");
            }
            exit(2);
        }

        $t = new Transaction(
            id: uniqid('tx_', true),
            type: $clean['type'],
            amount: $clean['amount'],
            category: $clean['category'],
            note: $clean['note'],
            createdAt: gmdate('c')
        );

        $this->store->add($t);

        echo "Added: {$t->type} {$t->amount} ({$t->category})\n";
    }

    public function list(): void
    {
        $items = $this->store->all();
        if (!$items) {
            echo "No transactions yet.\n";
            return;
        }

        $wId = 8; $wType = 7; $wAmt = 10; $wCat = 12; $wNote = 20; $wDate = 20;

        echo str_pad('ID', $wId) . ' '
           . str_pad('TYPE', $wType) . ' '
           . str_pad('AMOUNT', $wAmt) . ' '
           . str_pad('CATEGORY', $wCat) . ' '
           . str_pad('NOTE', $wNote) . ' '
           . str_pad('CREATED (UTC)', $wDate) . "\n";

        echo str_repeat('-', $wId + $wType + $wAmt + $wCat + $wNote + $wDate + 5) . "\n";

        foreach ($items as $t) {
            $shortId = substr($t->id, 0, $wId - 1);
            $amount  = number_format($t->amount, 2, '.', '');
            $cat     = mb_strimwidth($t->category, 0, $wCat - 1, '…', 'UTF-8');
            $note    = mb_strimwidth($t->note ?? '', 0, $wNote - 1, '…', 'UTF-8');
            $date    = substr($t->createdAt, 0, 19);

            echo str_pad($shortId, $wId) . ' '
               . str_pad($t->type, $wType) . ' '
               . str_pad($amount, $wAmt) . ' '
               . str_pad($cat, $wCat) . ' '
               . str_pad($note, $wNote) . ' '
               . str_pad($date, $wDate) . "\n";
        }
    }

    public function total(): void
    {
        $items = $this->store->all();

        $income = 0.0;
        $expense = 0.0;

        foreach ($items as $t) {
            if ($t->type === 'income') $income += $t->amount;
            if ($t->type === 'expense') $expense += $t->amount;
        }

        $net = $income - $expense;

        echo "Income : " . number_format($income, 2)  . PHP_EOL;
        echo "Expense: " . number_format($expense, 2) . PHP_EOL;
        echo "Net    : " . number_format($net, 2)     . PHP_EOL;
    }
}
