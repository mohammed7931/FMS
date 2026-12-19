<?php
namespace App\Livewire;
use App\Services\{SettingsService,FuelOperationService};
use Illuminate\Support\Facades\Gate;
use Livewire\{Component,WithFileUploads};
class Settings extends Component {
    use WithFileUploads;
    public array $form=[];public $logo=null;public bool $removeLogo=false;public string $message='';
    public function mount(SettingsService $service):void{Gate::authorize('fms.admin');$this->loadForm($service);}
    private function loadForm(SettingsService $service):void{$this->form=$service->all();unset($this->form['logo_path']);foreach(['diesel','petrol'] as $f){$this->form['min_'.$f]=number_format($this->form['min_'.$f.'_cl']/100,2,'.','');unset($this->form['min_'.$f.'_cl']);}}
    public function save(SettingsService $service){Gate::authorize('fms.admin');$data=$this->form;foreach(['diesel','petrol'] as $f){$v=(string)($data['min_'.$f]??'');$data['min_'.$f.'_cl']=preg_match('/\A0+(?:\.0{1,2})?\z/',$v)?0:FuelOperationService::quantity($v);} $service->save(auth()->user(),$data,$this->logo,$this->removeLogo);$this->logo=null;$this->removeLogo=false;$this->loadForm($service);session()->flash('fms_settings_saved','تم حفظ الإعدادات.');return redirect()->route('settings');}
    public function render(SettingsService $service){Gate::authorize('fms.admin');return view('livewire.settings',['logoPath'=>$service->get('logo_path')])->layout('components.layouts.app');}
}
