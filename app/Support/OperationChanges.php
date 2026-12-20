<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class OperationChanges
{
    public static function posted(array $data): array
    {
        $data['fuel'] ??= DB::table('funding_balances as b')
            ->join('fuel_types as f', 'f.id', '=', 'b.fuel_type_id')
            ->where('b.id', $data['funding_balance_id'] ?? null)->value('f.name');
        return ['نوع العملية' => isset($data['vehicle_id']) || isset($data['generator_id']) ? 'صرف' : 'وارد']
            + self::fields($data);
    }

    public static function fromAudit(object $entry): ?array
    {
        $before = json_decode($entry->before_data ?? '', true);
        $after = json_decode($entry->after_data ?? '', true);
        if (!isset($before['quantity_cl'], $after['quantity_cl'])) {
            return null;
        }

        // The new snapshot stores only the balance reference, not the fuel name.
        $balances = [$before['funding_balance_id'] ?? null, $after['funding_balance_id'] ?? null];
        if ($balances[0] != $balances[1]) {
            $fuels = DB::table('funding_balances as b')
                ->join('fuel_types as f', 'f.id', '=', 'b.fuel_type_id')
                ->whereIn('b.id', $balances)->pluck('f.name', 'b.id');
            $before['fuel'] ??= $fuels->get($balances[0]);
            $after['fuel'] ??= $fuels->get($balances[1]);
        } else {
            $after['fuel'] ??= $before['fuel'] ?? null;
        }

        $previous = self::fields($before);
        $changes = [];
        foreach (self::fields($after) as $label => $value) {
            if ($previous[$label] !== $value) {
                $changes[$label] = [$previous[$label], $value];
            }
        }
        return $changes;
    }

    private static function fields(array $data): array
    {
        $method = $data['supply_method'] ?? null;
        return [
            'تاريخ العملية' => $data['effective_date'] ?? null,
            'الجهة المانحة' => $data['source_snapshot'] ?? null,
            'نوع الوقود' => $data['fuel'] ?? null,
            'الكمية' => number_format($data['quantity_cl'] / 100, 2).' لتر',
            'طريقة الحصول' => ['donation' => 'تبرع', 'purchase' => 'شراء'][$method] ?? $method,
            'النقطة' => $data['location_snapshot'] ?? null,
            'نوع المستفيد' => isset($data['vehicle_id']) ? 'سيارة' : (isset($data['generator_id']) ? 'مولد' : null),
            'المستفيد' => $data['asset_snapshot'] ?? null,
            'المسؤول' => $data['responsible_snapshot'] ?? null,
            'الملاحظات' => $data['notes'] ?? '',
        ];
    }
}
