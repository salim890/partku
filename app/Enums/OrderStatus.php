<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case PACKED = 'packed';
    case SHIPPED = 'shipped';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public static function normalize(string $status): self
    {
        $clean = strtolower(trim($status));
        if ($clean === 'dikirim') {
            return self::SHIPPED;
        }
        if ($clean === 'selesai') {
            return self::COMPLETED;
        }

        return self::tryFrom($clean) ?? self::PENDING;
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending (Belum Bayar)',
            self::PAID      => 'Paid (Lunas)',
            self::PACKED    => 'Packed (Dikemas)',
            self::SHIPPED   => 'Shipped (Dikirim)',
            self::COMPLETED => 'Completed (Selesai)',
            self::CANCELLED => 'Cancelled (Batal)',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED], true);
    }

    /**
     * Strict sequential transitions:
     * Pending -> Paid -> Packed -> Shipped -> Completed.
     * Cancelled is only allowed from Pending or Paid.
     *
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::PENDING   => [self::PAID, self::CANCELLED],
            self::PAID      => [self::PACKED, self::CANCELLED],
            self::PACKED    => [self::SHIPPED],
            self::SHIPPED   => [self::COMPLETED],
            self::COMPLETED => [],
            self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $newStatus): bool
    {
        return in_array($newStatus, $this->allowedNextStatuses(), true);
    }
}
