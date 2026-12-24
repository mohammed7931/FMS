<?php
namespace App\Livewire;
use App\Services\InventoryQuery;
use Illuminate\Support\Facades\{DB,Gate};
use Livewire\{Component,WithPagination};
class Inventory extends Component {
    use WithPagination;
    public string $source=''; public string $fuel='';
    public function updated($name):void{if(in_array($name,['source','fuel']))$this->resetPage();}
    public function render(InventoryQuery $inventory, \App\Services\SettingsService $settings){Gate::authorize('fms.view');$q=DB::table('stock_movements as m')->join('funding_balances as b','b.id','=','m.funding_balance_id')->join('funding_sources as s','s.id','=','b.funding_source_id')->join('fuel_types as f','f.id','=','b.fuel_type_id')->join('operation_versions as v','v.id','=','m.version_id')->join('fuel_operations as o','o.id','=','v.operation_id')->when($this->source,fn($q)=>$q->where('s.id',$this->source))->when($this->fuel,fn($q)=>$q->where('f.id',$this->fuel));return view('livewire.inventory',['thresholds'=>['diesel'=>$settings->get('min_diesel_cl'),'petrol'=>$settings->get('min_petrol_cl')],'totals'=>$inventory->totals(),'accounts'=>$inventory->accounts(),'movements'=>$q->orderByDesc('m.id')->paginate(25,['m.*','s.name','f.name as fuel','o.operation_no','v.revision']),'sources'=>DB::table('funding_sources')->get(),'fuels'=>DB::table('fuel_types')->get()])->layout('components.layouts.app');}
}
