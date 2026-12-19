<?php

namespace App\Services;

use App\Support\StockTimeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Called only within the financial writer's locked database transaction. */
final class StockLedgerService
{
    public function assertAvailable(array $effects): void
    {
        foreach (array_unique(array_column($effects, 'account')) as $accountId) {
            $days = DB::table('stock_movements')
                ->where('funding_balance_id', $accountId)
                ->selectRaw('effective_date, SUM(delta_cl) as total')
                ->groupBy('effective_date')
                ->pluck('total', 'effective_date')
                ->map(fn ($value) => (int) $value)->all();

            foreach ($effects as $effect) {
                if ($effect['account'] == $accountId) {
                    $date = $effect['date'];
                    $days[$date] = ($days[$date] ?? 0) + $effect['delta'];
                }
            }
            $deficit = StockTimeline::firstDeficit($days);
            if ($deficit !== null) {
                throw ValidationException::withMessages(['operation' =>
                    'الرصيد غير كافٍ لدى الجهة المختارة أو يؤدي التعديل إلى رصيد سالب بتاريخ '.$deficit.'؛ اختر مصدرًا آخر أو عدّل الكمية.']);
            }
        }
    }

    public function refreshBalances(array $effects): void
    {
        foreach (array_unique(array_column($effects, 'account')) as $accountId) {
            DB::table('funding_balances')->where('id', $accountId)->update([
                'balance_cl' => DB::table('stock_movements')->where('funding_balance_id', $accountId)->sum('delta_cl'),
                'updated_at' => now(),
            ]);
        }
    }
}
