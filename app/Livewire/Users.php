<?php
namespace App\Livewire;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\{Component,WithPagination};
class Users extends Component {
    use WithPagination;
    #[Locked] public ?int $editing=null;
    public array $form=['name'=>'','email'=>'','role'=>'fuel_officer','password'=>'','password_confirmation'=>''];public string $message='';public string $search='';
    public function clearForm():void{Gate::authorize('fms.admin');$this->editing=null;$this->form=['name'=>'','email'=>'','role'=>'fuel_officer','password'=>'','password_confirmation'=>''];$this->resetValidation();}
    public function edit(int $id):void{Gate::authorize('fms.admin');$this->clearForm();$u=User::with('role')->findOrFail($id);$this->editing=$id;$this->form=array_merge($this->form,['name'=>$u->name,'email'=>$u->email,'role'=>$u->role->code]);}
    public function save(UserService $service):void{Gate::authorize('fms.admin');try{$service->save(auth()->user(),$this->editing,$this->form);}finally{$this->form['password']='';$this->form['password_confirmation']='';}$this->clearForm();$this->message='تم حفظ الحساب.';}
    public function toggle(int $id,UserService $service):void{$service->toggle(auth()->user(),$id);$this->message='تم تحديث الحالة.';}
    public function updatedSearch():void{$this->resetPage();}
    public function render(){Gate::authorize('fms.admin');return view('livewire.users',['rows'=>User::with('role')->when($this->search,fn($q)=>$q->where(fn($q)=>$q->where('name','like','%'.mb_substr($this->search,0,150).'%')->orWhere('email','like','%'.mb_substr($this->search,0,150).'%')))->orderBy('name')->paginate(20)])->layout('components.layouts.app');}
}
