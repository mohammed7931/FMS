<?php
namespace Database\Seeders;
use App\Models\{Role,FuelType,FundingSource,FundingBalance,Setting};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        DB::transaction(function(){
            foreach(config('fms.roles') as $code=>$name) Role::firstOrCreate(compact('code'),compact('name'));
            foreach(config('fms.fuels') as $code=>$name) FuelType::firstOrCreate(compact('code'),compact('name'));
            $source=FundingSource::where('is_self',true)->first() ?? FundingSource::create(['name'=>'التمويل الذاتي','name_key'=>'التمويل الذاتي','is_self'=>true,'is_active'=>true]);
            foreach(FuelType::all() as $fuel) FundingBalance::firstOrCreate(['funding_source_id'=>$source->id,'fuel_type_id'=>$fuel->id],['balance_cl'=>0]);
            foreach(config('fms.defaults') as $category=>$values) foreach($values as $key=>$value) Setting::firstOrCreate(['key'=>$key],compact('category','value'));
        });
    }
}
