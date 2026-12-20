<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class AuditDetails
{
    private const LABELS = [
        'name' => 'الاسم', 'email' => 'البريد الإلكتروني', 'role_id' => 'الدور',
        'is_active' => 'الحالة', 'address' => 'العنوان', 'phone' => 'الهاتف',
        'plate_number' => 'رقم اللوحة', 'responsible_person' => 'المسؤول',
        'location_id' => 'النقطة', 'fuel_type_id' => 'نوع الوقود',
        'org_name_ar' => 'اسم المؤسسة بالعربية', 'org_name_en' => 'اسم المؤسسة بالإنجليزية',
        'min_diesel_cl' => 'الحد الأدنى للسولار', 'min_petrol_cl' => 'الحد الأدنى للبنزين',
        'show_logo' => 'إظهار الشعار', 'show_employee' => 'إظهار الموظف',
        'show_date' => 'إظهار التاريخ', 'show_signature' => 'إظهار التوقيع',
        'report_footer' => 'تذييل التقرير', 'session_timeout_minutes' => 'مدة الخمول بالدقائق',
    ];

    public static function rows(object $entry): ?array
    {
        if ($entry->event === 'operation.corrected') {
            return OperationChanges::fromAudit($entry);
        }
        $before = json_decode($entry->before_data ?? '[]', true);
        $after = json_decode($entry->after_data ?? '', true);
        if (!is_array($before) || !is_array($after)) {
            return null;
        }
        if ($entry->event === 'operation.posted') {
            return isset($after['quantity_cl'])
                ? array_map(fn ($value) => [null, $value], array_filter(OperationChanges::posted($after), 'filled'))
                : null;
        }

        $rows = [];
        foreach (self::LABELS as $key => $label) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if ($old === $new || (blank($old) && blank($new))) {
                continue;
            }
            $pair = [self::format($key, $old), self::format($key, $new)];
            if ($pair[0] !== $pair[1]) {
                $rows[$label] = $pair;
            }
        }
        if (($before['logo_path'] ?? null) !== ($after['logo_path'] ?? null)) {
            $rows['الشعار'] = [empty($before['logo_path']) ? 'بدون شعار' : 'الشعار السابق',
                empty($after['logo_path']) ? 'بدون شعار' : 'شعار جديد'];
        }
        if (!empty($after['password_changed']) && $entry->event !== 'user.created') {
            $rows['كلمة المرور'] = [null, 'تم تغيير كلمة المرور'];
        }
        return $rows;
    }

    private static function format(string $key, mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        return match ($key) {
            'role_id' => DB::table('roles')->where('id', $value)->value('name') ?? "#$value",
            'location_id' => DB::table('locations')->where('id', $value)->value('name') ?? "#$value",
            'fuel_type_id' => DB::table('fuel_types')->where('id', $value)->value('name') ?? "#$value",
            'is_active' => $value ? 'نشط' : 'غير نشط',
            'show_logo', 'show_employee', 'show_date', 'show_signature' => $value ? 'نعم' : 'لا',
            'min_diesel_cl', 'min_petrol_cl' => number_format($value / 100, 2).' لتر',
            default => (string) $value,
        };
    }
}
