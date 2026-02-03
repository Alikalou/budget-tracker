<?php
declare(strict_types=1);

final class Transaction
{
    public function __construct(
        public string $id,
        public string $type,         // income|expense
        public float  $amount,
        public string $category,
        public string $note,
        public string $createdAt     // ISO 8601 UTC
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            (string)($data['id'] ?? ''),
            (string)($data['type'] ?? ''),
            (float)($data['amount'] ?? 0),
            (string)($data['category'] ?? ''),
            (string)($data['note'] ?? ''),
            (string)($data['createdAt'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'type'      => $this->type,
            'amount'    => $this->amount,
            'category'  => $this->category,
            'note'      => $this->note,
            'createdAt' => $this->createdAt,
        ];
    }
}
