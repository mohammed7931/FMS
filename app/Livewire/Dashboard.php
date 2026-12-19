<?php
namespace App\Livewire;
use App\Services\{InventoryQuery,SettingsService,OperationQuery};
use Illuminate\Support\Facades\{Gate,DB};
use Livewire\Component;
class Dashboard extends Component {
    public string $period='7';
    public function render(InventoryQuery $inventory, SettingsService $settings,OperationQuery $query) {
        Gate::authorize('fms.view');
        $days=in_array($this->period,['7','30'],true)?(int)$this->period:7;$today=now(config('fms.business_timezone'))->startOfDay();$from=$today->copy()->subDays($days-1)->toDateString();$rows=$query->details()->whereBetween('v.effective_date',[$from,$today->toDateString()])->get();$chart=[];for($i=0;$i<$days;$i++){$date=$today->copy()->subDays($days-1-$i)->toDateString();$r=$rows->where('effective_date',$date);$chart[]=['date'=>substr($date,5),'diesel'=>$r->where('kind','issue')->where('fuel_code','diesel')->sum('quantity_cl'),'petrol'=>$r->where('kind','issue')->where('fuel_code','petrol')->sum('quantity_cl')];} $max=max(1,...array_column($chart,'diesel'),...array_column($chart,'petrol'));
        return view('livewire.dashboard',['chart'=>$chart,'max'=>$max,'periodRows'=>$rows,'recent'=>$query->details()->orderByDesc('v.id')->limit(8)->get(),'totals'=>$inventory->totals(),'accounts'=>$inventory->accounts(),'thresholds'=>['diesel'=>$settings->get('min_diesel_cl'),'petrol'=>$settings->get('min_petrol_cl')]])->layout('components.layouts.app');
    }
}
