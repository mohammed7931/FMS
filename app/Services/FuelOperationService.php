<?php
namespace App\Services;
use App\Models\User;
use App\Support\FuelQuantity;
use InvalidArgumentException;
use Illuminate\Support\Facades\{DB,Gate,Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class FuelOperationService {
    public function __construct(private OperationQuery $query,private AuditService $audit, private StockLedgerService $ledger) {}
    private function fail(string $message): never { throw ValidationException::withMessages(['operation'=>$message]); }
    public static function quantity(string $value): int {
        try { return FuelQuantity::parse($value); }
        catch (InvalidArgumentException $error) { throw ValidationException::withMessages(['operation'=>$error->getMessage()]); }
    }
    public function post(User $actor,string $kind,array $input,string $key,array $confirmed=[],?int $operationId=null,?int $revision=null): array {
        Gate::forUser($actor)->authorize($operationId?'fms.admin':'fms.post');
        abort_unless(in_array($kind,['receipt','issue'],true),422);
        $data=Validator::make($input,['date'=>'required|date_format:Y-m-d|before_or_equal:'.now(config('fms.business_timezone'))->toDateString(),'source'=>'required|integer','fuel'=>'nullable|integer','location'=>'nullable|integer','asset_type'=>'nullable|in:vehicle,generator','asset'=>'nullable|integer','method'=>'nullable|in:donation,purchase','quantity'=>'required|string|max:12','notes'=>'nullable|string|max:2000','reason'=>$operationId?'required|string|max:1000':'nullable|string|max:1000'])->validate();
        if(!Str::isUuid($key)) $this->fail('مفتاح الطلب غير صالح.');
        if($operationId && trim($data['reason']??'')==='') $this->fail('سبب التصحيح إجباري.');
        $cl=self::quantity($data['quantity']); $hash=hash('sha256',json_encode([$actor->id,$kind,$operationId,$revision,$data],JSON_THROW_ON_ERROR));
        return DB::transaction(function() use($actor,$kind,$data,$cl,$hash,$key,$confirmed,$operationId,$revision){
            // Serialize all financial writers, including SQLite (first statement is a write).
            DB::table('fuel_types')->where('code','diesel')->update(['code'=>'diesel']);
            Gate::forUser($actor->fresh())->authorize($operationId?'fms.admin':'fms.post');
            $existing=DB::table('operation_versions')->where('request_key',$key)->first();
            if($existing){ if(!hash_equals($existing->request_hash,$hash)) $this->fail('مفتاح الطلب مستخدم لبيانات أخرى.'); return ['number'=>DB::table('fuel_operations')->where('id',$existing->operation_id)->value('operation_no')]; }
            $old=$operationId?$this->query->details()->where('o.id',$operationId)->first():null;
            if($operationId && (!$old||$old->kind!==$kind||(int)$old->revision!==$revision)) $this->fail('تم تغيير العملية. أعد فتحها قبل التصحيح.');
            $source=DB::table('funding_sources')->where('id',$data['source'])->lockForUpdate()->first();
            if(!$source||(!$source->is_active&&(!$old||$old->funding_source_id!=$source->id))) $this->fail('اختر جهة فعالة.');
            $location=$asset=null; $vehicleId=$generatorId=null; $fuelId=$data['fuel']??null;
            if($kind==='issue'){
                $type=$data['asset_type']??''; if(!in_array($type,['vehicle','generator'],true)) $this->fail('اختر نوع المستفيد.');
                $location=DB::table('locations')->where('id',$data['location']??null)->lockForUpdate()->first();
                $asset=DB::table($type==='vehicle'?'vehicles':'generators')->where('id',$data['asset']??null)->lockForUpdate()->first();
                $same=$old&&$old->location_id==($data['location']??null)&&($type==='vehicle'?$old->vehicle_id:$old->generator_id)==($data['asset']??null);
                if(!$location||!$asset||(!$same&&(!$location->is_active||!$asset->is_active||$asset->location_id!=$location->id))) $this->fail('المستفيد غير صالح للنقطة المحددة.');
                $fuelId=$same?$old->fuel_type_id:$asset->fuel_type_id;
                if($type==='vehicle') $vehicleId=$asset->id; else $generatorId=$asset->id;
            } else if(empty($data['method'])) $this->fail('اختر طريقة الحصول على الوقود.');
            $account=DB::table('funding_balances')->where('funding_source_id',$source->id)->where('fuel_type_id',$fuelId)->lockForUpdate()->first();
            if(!$account) $this->fail('اختر نوع الوقود.');
            $dupes=$this->query->details()->where('o.kind',$kind)->where('v.effective_date',$data['date']);
            if($operationId) $dupes->where('o.id','!=',$operationId);
            if($kind==='receipt') $dupes->where('v.funding_balance_id',$account->id); else $dupes->where($vehicleId?'v.vehicle_id':'v.generator_id',$vehicleId??$generatorId);
            $matches=$dupes->orderBy('v.id')->get(); $refs=$matches->pluck('id')->map(fn($v)=>(int)$v)->all();
            if(array_diff($refs,$confirmed)) return ['warning'=>$matches->map(fn($v)=>['id'=>$v->id,'number'=>$v->operation_no,'quantity'=>$v->quantity_cl,'source'=>$v->source_snapshot,'person'=>$v->poster_snapshot,'date'=>$v->effective_date,'time'=>$v->created_at,'asset'=>$v->asset_snapshot,'fuel'=>$v->fuel])->all()];
            $delta=$kind==='receipt'?$cl:-$cl; $previous=$old?($kind==='receipt'?$old->quantity_cl:-$old->quantity_cl):0;
            $effects=[['account'=>$account->id,'date'=>$data['date'],'delta'=>$delta]];
            if($old) $effects[]=['account'=>$old->funding_balance_id,'date'=>$old->effective_date,'delta'=>-$previous];
            $this->ledger->assertAvailable($effects);
            $number=$old?->operation_no??(($kind==='receipt'?'IN-':'OUT-').Str::ulid());
            $id=$operationId??DB::table('fuel_operations')->insertGetId(['operation_no'=>$number,'kind'=>$kind,'created_by'=>$actor->id,'creator_snapshot'=>$actor->name,'created_at'=>now()]);
            $sameAsset=$old&&$old->location_id==($location?->id)&&$old->vehicle_id==$vehicleId&&$old->generator_id==$generatorId;
            $version=['operation_id'=>$id,'revision'=>$old?$old->revision+1:1,'request_key'=>$key,'request_hash'=>$hash,'funding_balance_id'=>$account->id,'effective_date'=>$data['date'],'quantity_cl'=>$cl,'supply_method'=>$kind==='receipt'?$data['method']:null,'location_id'=>$location?->id,'vehicle_id'=>$vehicleId,'generator_id'=>$generatorId,'location_snapshot'=>$sameAsset?$old->location_snapshot:$location?->name,'asset_snapshot'=>$sameAsset?$old->asset_snapshot:($asset->plate_number??$asset->name??null),'responsible_snapshot'=>$sameAsset?$old->responsible_snapshot:($asset->responsible_person??null),'source_snapshot'=>$old&&$old->funding_source_id==$source->id?$old->source_snapshot:$source->name,'notes'=>$data['notes']??null,'correction_reason'=>$old?$data['reason']:null,'duplicate_confirmed'=>!empty($refs),'duplicate_refs'=>json_encode($refs),'posted_by'=>$actor->id,'poster_snapshot'=>$actor->name,'created_at'=>now()];
            $vid=DB::table('operation_versions')->insertGetId($version);
            if($old){ $posting=DB::table('stock_movements')->where('version_id',$old->id)->where('movement_kind','posting')->first(); if(!$posting) $this->fail('قيد العملية الأصلية غير موجود.'); DB::table('stock_movements')->insert(['version_id'=>$vid,'funding_balance_id'=>$old->funding_balance_id,'movement_kind'=>'reversal','reversal_of_id'=>$posting->id,'delta_cl'=>-$previous,'effective_date'=>$old->effective_date,'created_at'=>now()]); }
            DB::table('stock_movements')->insert(['version_id'=>$vid,'funding_balance_id'=>$account->id,'movement_kind'=>'posting','delta_cl'=>$delta,'effective_date'=>$data['date'],'created_at'=>now()]);
            $this->ledger->refreshBalances($effects);
            $this->audit->append($actor,$old?'operation.corrected':'operation.posted','fuel_operations',$id,$old?(array)$old:null,$version,$data['reason']??null);
            return ['number'=>$number];
        },3);
    }
}
