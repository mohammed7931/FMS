<?php
namespace App\Livewire;
use App\Services\MasterDataService;
use Illuminate\Support\Facades\{DB,Gate};
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
class MasterData extends Component {
    use WithPagination;
    #[Locked] public string $section;
    #[Locked] public ?int $editingId=null;
    public array $form=[];
    public string $search='';
    public string $message='';
    public function mount(string $section): void { Gate::authorize('fms.master'); app(MasterDataService::class)->table($section); $this->section=$section; $this->startNew(); }
    public function startNew(): void { Gate::authorize('fms.master'); $this->resetValidation(); $this->editingId=null; $this->form=['name'=>'','address'=>'','plate_number'=>'','responsible_person'=>'','location_id'=>'','fuel_type_id'=>'']; $this->message=''; }
    public function edit(int $id): void {
        Gate::authorize('fms.master'); $this->startNew();
        $row=DB::table(app(MasterDataService::class)->table($this->section))->where('id',$id)->first(); abort_unless($row,404);
        $this->editingId=$id; foreach(array_keys($this->form) as $key) if(isset($row->$key)) $this->form[$key]=(string)$row->$key;
    }
    public function save(MasterDataService $service): void {
        Gate::authorize('fms.master');
        $service->save(auth()->user(),$this->section,$this->editingId,$this->form);
        $this->startNew(); $this->message='تم الحفظ بنجاح.';
    }
    public function toggle(int $id, MasterDataService $service): void {
        Gate::authorize('fms.master');
        $row=DB::table($service->table($this->section))->where('id',$id)->first(); abort_unless($row,404);
        $service->setActive(auth()->user(),$this->section,$id,!(bool)$row->is_active); $this->message='تم تحديث الحالة.';
    }
    public function updatedSearch(): void { $this->resetPage(); }
    public function render(MasterDataService $service) {
        Gate::authorize('fms.master'); $field=$this->section==='vehicles'?'plate_number':'name';
        $query=DB::table($service->table($this->section));
        if(trim($this->search)!=='') $query->where($field,'like','%'.mb_substr(trim($this->search),0,150).'%');
        return view('livewire.master-data',['rows'=>$query->orderBy($field)->paginate(20),'locationNames'=>DB::table('locations')->pluck('name','id'),'fuelNames'=>DB::table('fuel_types')->pluck('name','id'),'locations'=>DB::table('locations')->where('is_active',true)->orderBy('name')->get(),'fuels'=>DB::table('fuel_types')->get()])->layout('components.layouts.app');
    }
}
