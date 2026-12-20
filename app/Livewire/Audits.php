<?php
namespace App\Livewire;
use Illuminate\Support\Facades\{DB,Gate};
use Livewire\{Component,WithPagination};
class Audits extends Component {
    use WithPagination;
    public string $event='';public string $search='';public ?int $detail=null;
    public function updated($name):void{if(in_array($name,['event','search']))$this->resetPage();}
    public function inspect(int $id):void{Gate::authorize('fms.audit');$this->detail = $this->detail === $id ? null : $id;}
    public function updatingPaginators(): void { $this->detail = null; }
    public function render(){Gate::authorize('fms.audit');$q=DB::table('audit_logs')->when($this->event,fn($q)=>$q->where('event',$this->event))->when($this->search,fn($q)=>$q->where('actor_snapshot','like','%'.mb_substr($this->search,0,150).'%'));return view('livewire.audits',['rows'=>$q->orderByDesc('id')->paginate(25),'events'=>DB::table('audit_logs')->distinct()->orderBy('event')->pluck('event')])->layout('components.layouts.app');}
}
