<?php
declare(strict_types=1);

final class TransactionStore
{
    public function __construct(
        private string $storageDir,
        private string $storageFile
    ) {}

    public function ensureStorage(): void
    {
        if (!is_dir($this->storageDir) && !mkdir($this->storageDir, 0775, true) && !is_dir($this->storageDir)) {
            fwrite(STDERR, "Error: cannot create storage directory.\n");
            exit(1);
        }

        if (!file_exists($this->storageFile)) {
            file_put_contents($this->storageFile, "[]\n", LOCK_EX);
        }
    }

    /** @return Transaction[] */
    public function all(): array
    {
        $raw = @file_get_contents($this->storageFile);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $data = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        if (!is_array($data)) {
            return [];
        }

        $out = [];
        foreach ($data as $row) {
            if (is_array($row)) {
                $out[] = Transaction::fromArray($row);
            }
        }
        return $out;
    }

    /** @param Transaction[] $items */
    public function saveAll(array $items): void
    {
        $rows = array_map(fn(Transaction $t) => $t->toArray(), $items);

        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            fwrite(STDERR, "Error: could not encode JSON.\n");
            exit(1);
        }

        $tmp = $this->storageFile . '.tmp';

        if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
            fwrite(STDERR, "Error: could not write data.\n");
            exit(1);
        }

        if (!@rename($tmp, $this->storageFile)) {
            fwrite(STDERR, "Error: could not finalize write.\n");
            exit(1);
        }
    }

    public function add(Transaction $t): void
    {
        $items = $this->all();
        $items[] = $t;
        $this->saveAll($items);
    }
}
