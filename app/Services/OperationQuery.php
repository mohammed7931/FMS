<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
final class OperationQuery {
    public function current() {
        return DB::table('operation_versions as v')->join('fuel_operations as o','o.id','=','v.operation_id')
            ->join('funding_balances as b','b.id','=','v.funding_balance_id')->join('fuel_types as f','f.id','=','b.fuel_type_id')
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('operation_versions as newer')->whereColumn('newer.operation_id','v.operation_id')->whereColumn('newer.revision','>','v.revision'));
    }
    public function details() { return $this->current()->select('v.*','o.operation_no','o.kind','o.creator_snapshot','o.created_at as original_created_at','b.funding_source_id','b.fuel_type_id','f.name as fuel','f.code as fuel_code'); }
    public function filters(array $filters) {
        $q=$this->details();
        foreach(['from'=>'v.effective_date','to'=>'v.effective_date','source'=>'b.funding_source_id','fuel'=>'b.fuel_type_id','location'=>'v.location_id','vehicle'=>'v.vehicle_id','generator'=>'v.generator_id','kind'=>'o.kind'] as $key=>$column) {
            if(!empty($filters[$key])) $q->where($column,match($key){'from'=>'>=','to'=>'<=',default=>'='},$filters[$key]);
        }
        return $q;
    }
}
