<?php

namespace App\Pricing;

use DateTimeImmutable;

final readonly class Coupon
{
    public function __construct(
        public string $code,
        public CouponKind $kind,
        public int $value,
        public ?DateTimeImmutable $expiresAt = null,
    ) {}

    /**
     * Resolve a coupon from its public code. Unknown codes return null.
     */
    public static function fromCode(?string $code): ?self
    {
        if ($code === null) {
            return null;
        }

        return self::catalog()[strtoupper($code)] ?? null;
    }

    /**
     * @return array<string, self>
     */
    private static function catalog(): array
    {
        return [
            'WELCOME10' => new self('WELCOME10', CouponKind::Percent, 10),
            'SAVE25' => new self('SAVE25', CouponKind::Flat, 2500),
            'FREESHIP' => new self('FREESHIP', CouponKind::FreeShipping, 0),
            'OLD5' => new self('OLD5', CouponKind::Percent, 5, new DateTimeImmutable('2020-01-01')),
        ];
    }

    public function isExpired(?DateTimeImmutable $now = null): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }

        return $this->expiresAt < ($now ?? new DateTimeImmutable);
    }
}
