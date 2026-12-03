<?php

namespace App\Support;

class ApplicationCode
{
    /**
     * Format ID pengajuan KP dengan prefiks KP-0001.
     */
    public static function format(int $internshipId, ?string $storedCode = null): string
    {
        if (is_string($storedCode) && trim($storedCode) !== '') {
            return trim($storedCode);
        }

        return 'KP-'.str_pad((string) $internshipId, 4, '0', STR_PAD_LEFT);
    }
}
