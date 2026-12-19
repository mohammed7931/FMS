<?php
namespace App\Services;
use App\Models\User;
use App\Support\NameKey;
use Illuminate\Support\Facades\{DB,Gate,Validator};
use Illuminate\Validation\{Rule,ValidationException};
final class MasterDataService {
    private const TABLES = ['locations'=>'locations','vehicles'=>'vehicles','generators'=>'generators','sources'=>'funding_sources'];
    public function __construct(private AuditService $audit) {}
    public function table(string $section): string { return self::TABLES[$section] ?? abort(404); }
    public function save(User $actor,string $section,?int $id,array $input): int {
        Gate::forUser($actor)->authorize('fms.master');
        $table=$this->table($section);
        return DB::transaction(function() use($actor,$section,$id,$input,$table){
            DB::table('fuel_types')->where('code','diesel')->update(['code'=>'diesel']);
            $old=$id ? DB::table($table)->where('id',$id)->lockForUpdate()->first() : null;
            if($id && !$old) abort(404);
            if($section==='sources' && $old?->is_self) throw ValidationException::withMessages(['form.name'=>'التمويل الذاتي سجل محمي.']);
            $rules=match($section){
                'locations'=>['name'=>'required|string|max:150','address'=>'required|string|max:255'],
                'sources'=>['name'=>'required|string|max:150'],
                'vehicles'=>['plate_number'=>'required|string|max:50','responsible_person'=>'required|string|max:150','location_id'=>['required','integer',Rule::exists('locations','id')->where('is_active',true)],'fuel_type_id'=>'required|integer|exists:fuel_types,id'],
                'generators'=>['name'=>'required|string|max:150','location_id'=>['required','integer',Rule::exists('locations','id')->where('is_active',true)],'fuel_type_id'=>'required|integer|exists:fuel_types,id'],
            };
            $input=array_map(fn($v)=>is_string($v)?trim($v):$v,$input);
            $validator=Validator::make($input,$rules);
            if($validator->fails()) $this->formErrors($validator->errors()->messages());
            $data=$validator->validated();
            $field=$section==='vehicles'?'plate_number':'name';
            $key=$section==='vehicles'?'plate_key':'name_key';
            $data[$key]=NameKey::make($data[$field]);
            $unique=Rule::unique($table,$key);
            if($id) $unique->ignore($id);
            if($section==='generators') $unique->where('location_id',$data['location_id']);
            if(Validator::make([$key=>$data[$key]],[$key=>[$unique]])->fails()) throw ValidationException::withMessages(['form.'.$field=>'هذا السجل موجود مسبقًا.']);
            $data['updated_at']=now();
            if($id) { DB::table($table)->where('id',$id)->update($data); }
            else {
                $id=DB::table($table)->insertGetId($data+['created_at'=>now(),'is_active'=>true]);
                if($section==='sources') foreach(DB::table('fuel_types')->pluck('id') as $fuel) DB::table('funding_balances')->insert(['funding_source_id'=>$id,'fuel_type_id'=>$fuel,'balance_cl'=>0,'created_at'=>now(),'updated_at'=>now()]);
            }
            $after=(array)DB::table($table)->where('id',$id)->first();
            $this->audit->append($actor,$old?'master.updated':'master.created',$table,$id,$old?(array)$old:null,$after);
            return $id;
        },3);
    }
    public function setActive(User $actor,string $section,int $id,bool $active): void {
        Gate::forUser($actor)->authorize('fms.master');
        $table=$this->table($section);
        DB::transaction(function() use($actor,$section,$id,$active,$table){
            DB::table('fuel_types')->where('code','diesel')->update(['code'=>'diesel']);
            $old=DB::table($table)->where('id',$id)->lockForUpdate()->first(); abort_unless($old,404);
            if($section==='sources' && $old->is_self) throw ValidationException::withMessages(['status'=>'التمويل الذاتي لا يمكن تعطيله.']);
            if(!$active && $section==='sources' && DB::table('funding_balances')->where('funding_source_id',$id)->where('balance_cl','>',0)->exists()) throw ValidationException::withMessages(['status'=>'لا يمكن تعطيل جهة ذات رصيد في هذه الدفعة.']);
            if(!$active && $section==='locations' && (DB::table('vehicles')->where('location_id',$id)->where('is_active',true)->exists() || DB::table('generators')->where('location_id',$id)->where('is_active',true)->exists())) throw ValidationException::withMessages(['status'=>'عطّل المستفيدين النشطين أولًا.']);
            if($active && in_array($section,['vehicles','generators'],true) && !DB::table('locations')->where('id',$old->location_id)->where('is_active',true)->exists()) throw ValidationException::withMessages(['status'=>'النقطة غير نشطة.']);
            if((bool)$old->is_active===$active) return;
            DB::table($table)->where('id',$id)->update(['is_active'=>$active,'updated_at'=>now()]);
            $this->audit->append($actor,$active?'master.activated':'master.disabled',$table,$id,(array)$old,(array)DB::table($table)->where('id',$id)->first());
        },3);
    }
    private function formErrors(array $messages): never {
        $mapped=[]; foreach($messages as $key=>$errors) $mapped['form.'.$key]=$errors;
        throw ValidationException::withMessages($mapped);
    }
}
