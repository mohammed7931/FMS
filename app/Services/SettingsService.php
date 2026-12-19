<?php
namespace App\Services;
use App\Models\{Setting,User};
use Illuminate\Support\Facades\{DB,Gate,Validator,Storage};
use Illuminate\Http\UploadedFile;
final class SettingsService {
    public function __construct(private AuditService $audit) {}
    public function get(string $key): mixed { $setting=Setting::where('key',$key)->first();if($setting)return $setting->value;foreach(config('fms.defaults') as $group)if(array_key_exists($key,$group))return $group[$key];return null; }
    public function all():array{$values=[];foreach(config('fms.defaults') as $group)$values=array_merge($values,$group);return array_replace($values,Setting::all()->pluck('value','key')->all());}
    public function save(User $actor,array $input,?UploadedFile $logo,bool $remove=false):void {
        Gate::forUser($actor)->authorize('fms.admin');
        $input['org_name_ar']=trim((string)($input['org_name_ar']??''));$data=Validator::make($input,['org_name_ar'=>'required|string|max:150','org_name_en'=>'nullable|string|max:150','address'=>'nullable|string|max:255','phone'=>'nullable|string|max:50','email'=>'nullable|email|max:254','min_diesel_cl'=>'required|integer|min:0|max:99999999999','min_petrol_cl'=>'required|integer|min:0|max:99999999999','show_logo'=>'required|boolean','show_employee'=>'required|boolean','show_date'=>'required|boolean','show_signature'=>'required|boolean','report_footer'=>'nullable|string|max:500','session_timeout_minutes'=>'required|integer|min:5|max:120'])->validate();
        $path=null;if($logo){Validator::make(['logo'=>$logo],['logo'=>'required|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=2000,max_height=2000'])->validate();$path=$logo->store('fms-brand','local');if(!$path)throw \RuntimeException('Logo storage failed.');}
        try{DB::transaction(function()use($actor,$data,$path,$remove){$before=$this->all();if($path||$remove)$data['logo_path']=$path;foreach(config('fms.defaults') as $category=>$values)foreach($values as $key=>$unused)if(array_key_exists($key,$data))Setting::updateOrCreate(['key'=>$key],['category'=>$category,'value'=>$data[$key],'updated_by'=>$actor->id]);$this->audit->append($actor,'settings.updated','settings',0,$before,$this->all());},3);}catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}
    }
}
