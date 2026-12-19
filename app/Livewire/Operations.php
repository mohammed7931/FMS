<?php
namespace App\Livewire;
use App\Services\{FuelOperationService,OperationQuery,MasterDataService};
use App\Support\FuelQuantity;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
class Operations extends Component {
    #[Locked] public string $mode;
    #[Locked] public string $kind='receipt';
    #[Locked] public string $requestKey;
    #[Locked] public ?int $operationId=null;
    #[Locked] public ?int $revision=null;
    #[Locked] public array $warning=[];
    #[Locked] public ?string $warningHash=null;
    public array $form=[];
    public string $selection=''; public string $message='';
    public string $search=''; public string $historyFrom=''; public string $historyTo=''; public string $historySource=''; public string $historyFuel='';
    #[Locked] public string $adding=''; public array $newRecord=[];
    public function startAdd(string $section):void { $this->authorizePage(); abort_unless(in_array($section,['sources','locations','vehicles','generators'],true),422); $this->adding=$section; $this->newRecord=['name'=>'','address'=>'','plate_number'=>'','responsible_person'=>'','location_id'=>$this->form['location'],'fuel_type_id'=>'']; }
    public function cancelAdd():void {$this->adding='';$this->newRecord=[];}
    public function saveNew(MasterDataService $service):void { $this->authorizePage(); abort_unless($this->adding!== '',422); $section=$this->adding; $id=$service->save(auth()->user(),$section,null,$this->newRecord); if($section==='sources')$this->form['source']=(string)$id; elseif($section==='locations'){$this->form['location']=(string)$id;$this->form['asset']='';} else {$this->form['asset_type']=$section==='vehicles'?'vehicle':'generator';$this->form['location']=(string)$this->newRecord['location_id'];$this->form['asset']=(string)$id;} $this->cancelAdd();$this->cancelWarning();$this->resetValidation(); }
    public function chooseSource(int $id):void {$this->authorizePage();$this->form['source']=(string)$id;$this->cancelWarning();}
    public function selectOperation(int $id,OperationQuery $query):void {$this->authorizePage();abort_unless($this->mode==='correction',403);$this->selection=(string)$id;$this->loadOperation($query);}
    public function mount(string $mode): void { $this->mode=$mode; $this->authorizePage(); $this->kind=$mode==='issue'?'issue':'receipt'; $this->resetForm(); }
    private function authorizePage(): void { Gate::authorize($this->mode==='correction'?'fms.admin':'fms.post'); }
    private function resetForm(): void { $this->form=['date'=>now(config('fms.business_timezone'))->toDateString(),'source'=>'','fuel'=>'','location'=>'','asset_type'=>'vehicle','asset'=>'','method'=>'donation','quantity'=>'','notes'=>'','reason'=>'']; $this->requestKey=(string)Str::uuid(); $this->warning=[]; $this->warningHash=null; }
    public function updatedForm($value,$key): void { if(in_array($key,['location','asset_type'])) $this->form['asset']=''; $this->warning=[]; $this->warningHash=null; }
    public function updatedSelection():void {$this->loadOperation(app(OperationQuery::class));}
    public function loadOperation(OperationQuery $query): void { $this->authorizePage(); abort_unless($this->mode==='correction',403); $this->resetForm(); $this->resetValidation(); $this->message=''; $this->operationId=null; $this->revision=null; $v=$query->details()->where('o.id',$this->selection)->first(); if(!$v)return; $this->kind=$v->kind; $this->operationId=$v->operation_id; $this->revision=$v->revision; $this->form=['date'=>$v->effective_date,'source'=>(string)$v->funding_source_id,'fuel'=>(string)$v->fuel_type_id,'location'=>(string)$v->location_id,'asset_type'=>$v->vehicle_id?'vehicle':'generator','asset'=>(string)($v->vehicle_id??$v->generator_id),'method'=>$v->supply_method??'donation','quantity'=>number_format($v->quantity_cl/100,2,'.',''),'notes'=>$v->notes??'','reason'=>'']; }
    public function save(FuelOperationService $service): void { $this->submit($service,[]); }
    public function confirm(FuelOperationService $service): void { if($this->warningHash!==hash('sha256',json_encode($this->form))) { $this->warning=[]; return; } $this->submit($service,array_column($this->warning,'id')); }
    public function cancelWarning(): void { $this->warning=[]; $this->warningHash=null; }
    private function submit(FuelOperationService $service,array $refs): void {
        $this->authorizePage(); if($this->mode==='correction'&&!$this->operationId) return;
        $result=$service->post(auth()->user(),$this->kind,$this->form,$this->requestKey,$refs,$this->operationId,$this->revision);
        if(isset($result['warning'])) { $this->warning=$result['warning']; $this->warningHash=hash('sha256',json_encode($this->form)); return; }
        $this->message='تم الحفظ: '.$result['number']; $this->operationId=null;$this->revision=null;$this->selection='';$this->resetForm();
    }
    public function render(OperationQuery $query) {
        $this->authorizePage(); $old=$this->operationId?$query->details()->where('o.id',$this->operationId)->first():null;
        $assets=empty($this->form['location']) ? collect() : DB::table($this->form['asset_type']==='generator'?'generators':'vehicles')->where(fn($q)=>$q->where('location_id',$this->form['location'])->where('is_active',true)->orWhere('id',$old&&$old->location_id==$this->form['location']?($this->form['asset_type']==='generator'?$old->generator_id:$old->vehicle_id):null))->get();
        $selected=$assets->firstWhere('id',$this->form['asset']); $fuel=$this->kind==='receipt'?$this->form['fuel']:($old&&$old->location_id==$this->form['location']&&($this->form['asset_type']==='vehicle'?$old->vehicle_id:$old->generator_id)==$this->form['asset']?$old->fuel_type_id:$selected?->fuel_type_id);
        $balances=DB::table('funding_balances as b')->join('funding_sources as s','s.id','=','b.funding_source_id')->where('fuel_type_id',$fuel?:null)->where(fn($q)=>$q->where('s.is_active',true)->orWhere('s.id',$old?->funding_source_id))->get(['b.*','s.name']);
        $original=$old?DB::table('operation_versions as v')->join('funding_balances as b','b.id','=','v.funding_balance_id')->join('fuel_types as f','f.id','=','b.fuel_type_id')->where('v.operation_id',$old->operation_id)->orderBy('v.revision')->first(['v.*','f.name as fuel']):null;
        $history=$old?DB::table('operation_versions')->where('operation_id',$old->operation_id)->orderByDesc('revision')->get():collect();
        $pointTotals=$this->kind==='issue'&&$this->form['location']?$query->current()->where('o.kind','issue')->where('v.effective_date',$this->form['date'])->where('v.location_id',$this->form['location'])->groupBy('f.name')->selectRaw('f.name as fuel, SUM(v.quantity_cl) as amount')->get():collect();
        $preview=[]; $account=$balances->firstWhere('funding_source_id',$this->form['source']);
        $amount=FuelQuantity::preview((string)$this->form['quantity']);
        if($old){$prev=DB::table('funding_balances')->where('id',$old->funding_balance_id)->first();if($prev)$preview[$prev->id]=['name'=>$old->source_snapshot.' / '.$old->fuel,'before'=>$prev->balance_cl,'after'=>$prev->balance_cl+($old->kind==='issue'?$old->quantity_cl:-$old->quantity_cl)];}
        if($account){$preview[$account->id]??=['name'=>$account->name,'before'=>$account->balance_cl,'after'=>$account->balance_cl];$preview[$account->id]['after']+=($this->kind==='receipt'?$amount:-$amount);}
        $recent=$query->details()->when($this->mode!=='correction',fn($q)=>$q->where('o.kind',$this->kind))->when($this->search,fn($q)=>$q->where(fn($q)=>$q->where('o.operation_no','like','%'.mb_substr($this->search,0,100).'%')->orWhere('v.source_snapshot','like','%'.mb_substr($this->search,0,100).'%')->orWhere('v.asset_snapshot','like','%'.mb_substr($this->search,0,100).'%')))->when($this->historyFrom,fn($q)=>$q->where('v.effective_date','>=',$this->historyFrom))->when($this->historyTo,fn($q)=>$q->where('v.effective_date','<=',$this->historyTo))->when($this->historySource,fn($q)=>$q->where('b.funding_source_id',$this->historySource))->when($this->historyFuel,fn($q)=>$q->where('b.fuel_type_id',$this->historyFuel))->orderByDesc('v.id')->limit(100)->get();
        return view('livewire.operations',['old'=>$old,'original'=>$original,'history'=>$history,'pointTotals'=>$pointTotals,'preview'=>$preview,'account'=>$account,'amount'=>$amount,'assets'=>$assets,'selected'=>$selected,'fuel'=>$fuel,'balances'=>$balances,'sources'=>DB::table('funding_sources')->where(fn($q)=>$q->where('is_active',true)->orWhere('id',$old?->funding_source_id))->orderBy('name')->get(),'locations'=>DB::table('locations')->where(fn($q)=>$q->where('is_active',true)->orWhere('id',$old?->location_id))->get(),'fuels'=>DB::table('fuel_types')->get(),'recent'=>$recent])->layout('components.layouts.app');
    }
}
