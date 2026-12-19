<?php

namespace App\Support;

/** Pure daily ledger calculation; independent of Laravel and the database. */
final class StockTimeline
{
    /** @param array<string,int> $days
     *  @return string|null First effective date with a negative balance.
     */
    public static function firstDeficit(array $days): ?string
    {
        ksort($days, SORT_STRING);
        $running = 0;
        foreach ($days as $date => $delta) {
            $running += $delta;
            if ($running < 0) {
                return $date;
            }
        }
        return null;
    }
}
