<?php
namespace App\Support;
use Illuminate\Support\Str;
final class NameKey {
    public static function make(string $value): string {
        return Str::lower(trim(strtr($value,array_combine(preg_split('//u','٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹',-1,PREG_SPLIT_NO_EMPTY),str_split('01234567890123456789')))));
    }
}
