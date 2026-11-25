<?php

namespace App\Services;

use InvalidArgumentException;

class OrderPricing
{
    private const MAX_TOTAL_CENTS = 999_999_999_999;

    public function lineTotalCents(string $unitPrice, string $quantity): ?int
    {
        $unitPriceCents = $this->toCents($unitPrice);
        $quantityThousandths = $this->toThousandths($quantity);

        if ($quantityThousandths < 1) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }

        if ($unitPriceCents > intdiv(self::MAX_TOTAL_CENTS * 1000, $quantityThousandths)) {
            return null;
        }

        return intdiv(($unitPriceCents * $quantityThousandths) + 500, 1000);
    }

    public function formatCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    public function formatRupiah(string $amount): string
    {
        $amountCents = $this->toCents($amount);

        return 'Rp '.number_format(intdiv($amountCents, 100), 0, ',', '.').','.str_pad((string) ($amountCents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function totalFits(int $subtotalCents, int $lineTotalCents): bool
    {
        return $lineTotalCents <= self::MAX_TOTAL_CENTS - $subtotalCents;
    }

    public function amountCents(string $amount): int
    {
        return $this->toCents($amount);
    }

    private function toCents(string $amount): int
    {
        if (preg_match('/\A(\d+)(?:\.(\d{1,2}))?\z/', $amount, $matches) !== 1) {
            throw new InvalidArgumentException('Amount must have at most two decimal places.');
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function toThousandths(string $quantity): int
    {
        if (preg_match('/\A(\d+)(?:\.(\d{1,3}))?\z/', $quantity, $matches) !== 1) {
            throw new InvalidArgumentException('Quantity must have at most three decimal places.');
        }

        return ((int) $matches[1] * 1000) + (int) str_pad($matches[2] ?? '', 3, '0');
    }
}
