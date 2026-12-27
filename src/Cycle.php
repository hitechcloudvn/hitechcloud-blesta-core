<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta;

use HiTechCloud\Reseller\Exception\ResellerException;

/** Blesta pricing term/period ↔ HiTechCloud cycle code. */
final class Cycle
{
    private const MONTHS = [1 => 'm', 3 => 'q', 6 => 's', 12 => 'a', 24 => 'b', 36 => 't', 48 => 'p4', 60 => 'p5'];

    public static function fromTerm(int $term, string $period): string
    {
        if ($period === 'onetime') {
            return 'free';
        }
        $months = match ($period) {
            'month' => $term,
            'year' => $term * 12,
            default => 0,
        };
        if (!isset(self::MONTHS[$months])) {
            throw new ResellerException(sprintf('HiTechCloud has no billing cycle of %d %s(s); use 1/3/6 months or 1-5 years.', $term, $period));
        }

        return self::MONTHS[$months];
    }

    /** @return array{0: int, 1: string} term, period */
    public static function toTerm(string $code): array
    {
        $months = array_search($code, self::MONTHS, true);
        if ($months === false) {
            throw new ResellerException('Unknown HiTechCloud cycle ' . $code);
        }

        return $months % 12 === 0 ? [intdiv($months, 12), 'year'] : [$months, 'month'];
    }
}
