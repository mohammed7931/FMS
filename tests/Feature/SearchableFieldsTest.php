<?php

namespace Tests\Feature;

use App\Livewire\Operations;
use App\Models\Role;
use App\Models\User;
use App\Services\MasterDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SearchableFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_selector_preserves_point_asset_and_fuel_dependencies(): void
    {
        $this->seed();
        $this->withoutVite();
        $officer = new User([
            'name' => 'Fuel Officer',
            'email' => 'search-test@example.test',
            'password' => 'test-password-123',
        ]);
        $officer->role_id = Role::where('code', 'fuel_officer')->value('id');
        $officer->is_active = true;
        $officer->save();
        $this->actingAs($officer);

        $master = app(MasterDataService::class);
        $firstPoint = $master->save($officer, 'locations', null, ['name' => 'النقطة الأولى', 'address' => 'عنوان أول']);
        $secondPoint = $master->save($officer, 'locations', null, ['name' => 'النقطة الثانية', 'address' => 'عنوان ثان']);
        $fuel = DB::table('fuel_types')->where('code', 'diesel')->value('id');
        $vehicle = $master->save($officer, 'vehicles', null, [
            'plate_number' => 'TEST-1234', 'responsible_person' => 'أحمد خالد',
            'location_id' => $firstPoint, 'fuel_type_id' => $fuel,
        ]);
        $other = $master->save($officer, 'vehicles', null, [
            'plate_number' => 'TEST-5678', 'responsible_person' => 'محمد',
            'location_id' => $secondPoint, 'fuel_type_id' => $fuel,
        ]);

        Livewire::test(Operations::class, ['mode' => 'issue'])
            ->assertSeeHtml('id="issue-location"')
            ->assertSeeHtml('id="issue-asset"')
            ->assertSeeHtml('id="operation-source"')
            ->set('form.location', (string) $firstPoint)
            ->assertViewHas('assets', fn ($assets) => $assets->pluck('id')->map(fn ($id) => (int) $id)->all() === [$vehicle])
            ->set('form.asset', (string) $vehicle)
            ->assertViewHas('fuel', fn ($value) => (int) $value === (int) $fuel)
            ->set('form.location', (string) $secondPoint)
            ->assertSet('form.asset', '')
            ->assertViewHas('assets', fn ($assets) => $assets->pluck('id')->map(fn ($id) => (int) $id)->all() === [$other])
            ->set('form.asset_type', 'generator')
            ->assertSet('form.asset', '')
            ->assertViewHas('assets', fn ($assets) => $assets->isEmpty());
    }
}
