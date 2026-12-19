<?php
namespace App\Livewire;
use App\Services\ReportService;
use Illuminate\Support\Facades\{DB,Gate};
use Livewire\Component;
use Livewire\Attributes\Locked;
class Reports extends Component {
    public array $form=['report'=>'all','from'=>'','to'=>'','source'=>'','fuel'=>'','location'=>'','asset_type'=>'','vehicle'=>'','generator'=>'','kind'=>''];
    #[Locked] public array $applied=[];
    public function mount(): void { Gate::authorize('fms.view'); $this->form['from']=now(config('fms.business_timezone'))->startOfMonth()->toDateString();$this->form['to']=now(config('fms.business_timezone'))->toDateString();$this->applied=$this->form; }
    public function updatedForm($value,$key): void { if(in_array($key,['location','asset_type'])){ $this->form['vehicle']='';$this->form['generator']=''; } if($key==='report')$this->form['kind']=''; }
    public function apply(ReportService $service): void { Gate::authorize('fms.view');$service->build($this->form);$this->applied=$service->filters($this->form); }
    public function render(ReportService $service){ Gate::authorize('fms.view');return view('livewire.reports',['data'=>$service->build($this->applied),'sources'=>DB::table('funding_sources')->orderBy('name')->get(),'fuels'=>DB::table('fuel_types')->get(),'locations'=>DB::table('locations')->get(),'vehicles'=>DB::table('vehicles')->when($this->form['location'],fn($q)=>$q->where('location_id',$this->form['location']))->get(),'generators'=>DB::table('generators')->when($this->form['location'],fn($q)=>$q->where('location_id',$this->form['location']))->get()])->layout('components.layouts.app'); }
}
