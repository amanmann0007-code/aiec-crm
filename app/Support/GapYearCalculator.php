<?php

namespace App\Support;

class GapYearCalculator
{
    public static function fromPassOutYear($year): ?string
    {
        if ($year === null || $year === '' || !is_numeric($year)) {
            return null;
        }

        $gap = max(0, now()->year - (int) $year);

        if ($gap === 0) {
            return 'No GAP';
        }

        return $gap . ($gap === 1 ? ' year' : ' years');
    }
}
