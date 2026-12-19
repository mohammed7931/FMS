<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Gate,Validator};
use Illuminate\Validation\ValidationException;
final class ReportService {
    public function __construct(private OperationQuery $operations) {}
    public function filters(array $input): array {
        $data=Validator::make($input,['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','source'=>'nullable|integer|exists:funding_sources,id','fuel'=>'nullable|integer|exists:fuel_types,id','location'=>'nullable|integer|exists:locations,id','asset_type'=>'nullable|in:vehicle,generator','vehicle'=>'nullable|integer|exists:vehicles,id','generator'=>'nullable|integer|exists:generators,id','kind'=>'nullable|in:receipt,issue','report'=>'nullable|in:all,donor,receipt,issue,location,asset,balance'])->validate();
        $data=array_filter($data,fn($v)=>$v!==null&&$v!=='');
        if(isset($data['from'],$data['to'])&&$data['from']>$data['to']) throw ValidationException::withMessages(['report'=>'تاريخ البداية بعد النهاية.']);
        if(($data['report']??'')==='donor'&&!isset($data['source']))throw ValidationException::withMessages(['report'=>'اختر الجهة المانحة.']);
        if(($data['report']??'')==='location'&&!isset($data['location']))throw ValidationException::withMessages(['report'=>'اختر النقطة.']);
        if(($data['report']??'')==='asset'&&!isset($data['vehicle'])&&!isset($data['generator']))throw ValidationException::withMessages(['report'=>'اختر السيارة أو المولد.']);
        if(in_array($data['report']??'', ['receipt','issue'],true)) $data['kind']=$data['report'];
        if(in_array($data['report']??'', ['location','asset'],true)||isset($data['location'])||isset($data['asset_type'])||isset($data['vehicle'])||isset($data['generator'])) $data['kind']='issue';
        return $data;
    }
    public function build(array $input,int $limit=10000): array {
        Gate::authorize('fms.view'); return DB::transaction(fn()=>$this->snapshot($input,$limit));
    }
    private function snapshot(array $input,int $limit):array { $f=$this->filters($input); $q=$this->operations->filters($f);
        if(isset($f['asset_type'])) $q->whereNotNull($f['asset_type']==='vehicle'?'v.vehicle_id':'v.generator_id');
        $rows=$q->orderBy('v.effective_date')->orderBy('v.id')->limit($limit+1)->get();
        if($rows->count()>$limit) throw ValidationException::withMessages(['report'=>'عدد السجلات كبير؛ حدد فترة أقصر (الحد '.$limit.').']);
        $consumption=isset($f['location'])||isset($f['asset_type'])||isset($f['vehicle'])||isset($f['generator'])||isset($f['kind']);
        $totals=[]; $sites=[]; $assets=[];
        foreach(DB::table('fuel_types')->get() as $fuel){
            if(isset($f['fuel'])&&$f['fuel']!=$fuel->id)continue;
            $subset=$rows->where('fuel_type_id',$fuel->id); $in=$subset->where('kind','receipt')->sum('quantity_cl'); $out=$subset->where('kind','issue')->sum('quantity_cl');
            $ledger=DB::table('stock_movements as m')->join('funding_balances as b','b.id','=','m.funding_balance_id')->where('b.fuel_type_id',$fuel->id)->when(isset($f['source']),fn($q)=>$q->where('b.funding_source_id',$f['source']));
            $opening=isset($f['from'])?(clone $ledger)->where('m.effective_date','<',$f['from'])->sum('m.delta_cl'):0;
            $closing=(clone $ledger)->when(isset($f['to']),fn($q)=>$q->where('m.effective_date','<=',$f['to']))->sum('m.delta_cl');
            $totals[]=['fuel'=>$fuel->name,'code'=>$fuel->code,'in'=>$in,'out'=>$out,'opening'=>$consumption?null:$opening,'closing'=>$consumption?null:$closing];
        }
        foreach($rows->where('kind','issue') as $r){ $s=$r->location_snapshot.' | '.$r->fuel; $a=$r->location_snapshot.' | '.($r->vehicle_id?'سيارة ':'مولد ').$r->asset_snapshot.' | '.$r->fuel; $sites[$s]=($sites[$s]??0)+$r->quantity_cl; $assets[$a]=($assets[$a]??0)+$r->quantity_cl; }
        $accounts=DB::table('funding_balances as b')->join('funding_sources as s','s.id','=','b.funding_source_id')->join('fuel_types as f','f.id','=','b.fuel_type_id')->when(isset($f['source']),fn($q)=>$q->where('s.id',$f['source']))->when(isset($f['fuel']),fn($q)=>$q->where('f.id',$f['fuel']))->orderBy('s.name')->get(['b.id','s.name','f.name as fuel','b.balance_cl']);
        foreach($accounts as $a){$ledger=DB::table('stock_movements')->where('funding_balance_id',$a->id);$a->opening=isset($f['from'])?(clone $ledger)->where('effective_date','<',$f['from'])->sum('delta_cl'):0;$a->closing=(clone $ledger)->when(isset($f['to']),fn($q)=>$q->where('effective_date','<=',$f['to']))->sum('delta_cl');}
        $labels=[];foreach(['source'=>['funding_sources','name'],'fuel'=>['fuel_types','name'],'location'=>['locations','name'],'vehicle'=>['vehicles','plate_number'],'generator'=>['generators','name']] as $key=>[$table,$column]) if(isset($f[$key]))$labels[$key]=DB::table($table)->where('id',$f[$key])->value($column);
        return compact('f','rows','totals','sites','assets','accounts','consumption','labels');
    }
}
