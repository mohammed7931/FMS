<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Gate,Validator};
use Illuminate\Validation\{Rule,ValidationException};
final class UserService {
    public function __construct(private AuditService $audit){}
    public function save(User $actor,?int $id,array $input):void {
        Gate::forUser($actor)->authorize('fms.admin');$input['email']=strtolower(trim((string)($input['email']??'')));$input['name']=trim((string)($input['name']??''));
        $unique=Rule::unique('users','email');if($id)$unique->ignore($id);
        $data=Validator::make($input,['name'=>'required|string|max:150','email'=>['required','email','max:254',$unique],'role'=>'required|in:admin,fuel_officer,management','password'=>[$id?'nullable':'required','string','min:'.config('fms.password_min_length', 15),'max:72','confirmed']])->validate();
        if(!empty($data['password'])&&strlen($data['password'])>72)throw ValidationException::withMessages(['password'=>'كلمة المرور تتجاوز 72 بايت.']);
        DB::transaction(function()use($actor,$id,$data){
            DB::table('roles')->where('code','admin')->update(['code'=>'admin']);Gate::forUser($actor->fresh())->authorize('fms.admin');$user=$id?User::findOrFail($id):new User();$old=$id?$user->only(['name','email','role_id','is_active']):null;$role=DB::table('roles')->where('code',$data['role'])->value('id');
            if($id===$actor->id && $data['role']!=='admin')throw ValidationException::withMessages(['role'=>'لا يمكنك تغيير دور حسابك.']);
            $user->name=$data['name'];$user->email=$data['email'];$user->role_id=$role;if(!$id)$user->is_active=true;
            $changed=!empty($data['password']);if($changed)$user->password=$data['password'];$user->save();
            if($id&&($changed||$old['role_id']!=$role||$old['email']!==$user->email))DB::table('sessions')->where('user_id',$id)->delete();
            $this->audit->append($actor,$id?'user.updated':'user.created','users',$user->id,$old,$user->only(['name','email','role_id','is_active'])+['password_changed'=>$changed]);
        },3);
    }
    public function toggle(User $actor,int $id):void {
        Gate::forUser($actor)->authorize('fms.admin');if($actor->id===$id)throw ValidationException::withMessages(['status'=>'لا يمكنك تعطيل حسابك.']);
        DB::transaction(function()use($actor,$id){DB::table('roles')->where('code','admin')->update(['code'=>'admin']);Gate::forUser($actor->fresh())->authorize('fms.admin');$u=User::findOrFail($id);$before=(bool)$u->is_active;$u->is_active=!$before;$u->save();if(!$u->is_active)DB::table('sessions')->where('user_id',$id)->delete();$this->audit->append($actor,'user.status','users',$id,['is_active'=>$before],['is_active'=>$u->is_active]);},3);
    }
}
