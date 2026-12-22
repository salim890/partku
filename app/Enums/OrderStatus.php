<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case PACKED = 'packed';
    case SHIPPED = 'shipped';
    case COMPLETED = 'completed';
    case RETURNED = 'returned';
    case CANCELLED = 'cancelled';

    public static function normalize(string $status): self
    {
        $clean = strtolower(trim($status));
        return match ($clean) {
            'belum bayar', 'pending'           => self::PENDING,
            'lunas', 'dibayar', 'paid'         => self::PAID,
            'dikemas', 'packed'                => self::PACKED,
            'dikirim', 'shipped'               => self::SHIPPED,
            'selesai', 'completed'             => self::COMPLETED,
            'pengembalian', 'retur', 'return', 'returned' => self::RETURNED,
            'batal', 'dibatalkan', 'cancelled', 'canceled' => self::CANCELLED,
            default                            => self::tryFrom($clean) ?? self::PENDING,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Belum Bayar',
            self::PAID      => 'Dibayar (Lunas)',
            self::PACKED    => 'Dikemas',
            self::SHIPPED   => 'Dikirim',
            self::COMPLETED => 'Selesai',
            self::RETURNED  => 'Pengembalian',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING   => 'bg-warning text-dark',
            self::PAID      => 'bg-success',
            self::PACKED    => 'bg-primary',
            self::SHIPPED   => 'bg-info text-dark',
            self::COMPLETED => 'bg-success',
            self::RETURNED  => 'bg-secondary',
            self::CANCELLED => 'bg-danger',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::CANCELLED, self::RETURNED], true);
    }

    /**
     * Strict sequential transitions:
     * Pending -> Paid -> Packed -> Shipped -> Completed.
     * Cancelled allowed from Pending, Paid, or Packed.
     * Returned allowed from Shipped or Completed.
     *
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::PENDING   => [self::PAID, self::CANCELLED],
            self::PAID      => [self::PACKED, self::CANCELLED],
            self::PACKED    => [self::SHIPPED, self::CANCELLED],
            self::SHIPPED   => [self::COMPLETED, self::RETURNED],
            self::COMPLETED => [self::RETURNED],
            self::RETURNED  => [],
            self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $newStatus): bool
    {
        return in_array($newStatus, $this->allowedNextStatuses(), true);
    }

    /**
     * Statuses that count as valid/paid sales.
     *
     * @return list<string>
     */
    public static function soldValues(): array
    {
        return ['paid', 'packed', 'shipped', 'completed', 'dikirim', 'selesai'];
    }
}
