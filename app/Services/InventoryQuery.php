<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
final class InventoryQuery {
    public function totals(): array {
        return DB::table('fuel_types')->leftJoin('funding_balances','fuel_types.id','=','funding_balances.fuel_type_id')->groupBy('fuel_types.code')->selectRaw('fuel_types.code, COALESCE(SUM(funding_balances.balance_cl),0) AS total')->pluck('total','code')->map(fn($v)=>(int)$v)->all();
    }
    public function accounts(): array {
        return DB::table('funding_sources as s')->join('funding_balances as b','s.id','=','b.funding_source_id')->join('fuel_types as f','b.fuel_type_id','=','f.id')->orderBy('s.name')->orderBy('f.code')->get(['s.name','f.name as fuel','b.balance_cl'])->all();
    }
}
