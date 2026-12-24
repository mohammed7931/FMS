<?php
namespace Tests\Feature;
use App\Models\{Role,User};
use App\Services\{MasterDataService,FuelOperationService,ReportService,OperationQuery};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class FuelLedgerTest extends TestCase {
    use RefreshDatabase;
    public function test_dashboard_uses_current_stock_and_limits_movement_totals_to_selected_period(): void
    {
        $input = $this->input('receipt', $this->a, '350');
        $input['date'] = now(config('fms.business_timezone'))->subDays(12)->toDateString();
        app(FuelOperationService::class)->post($this->admin, 'receipt', $input, (string) Str::uuid(), []);
        $this->postFuelOperation('issue', $this->a, '10.25');
        \Livewire\Livewire::test(\App\Livewire\Dashboard::class)
            ->assertSee('339.75')->assertSee('10.25')
            ->assertViewHas('periodRows', fn ($rows) => $rows->where('kind', 'receipt')->isEmpty())
            ->set('period', '30')->assertSee('350.00')->assertSee('339.75')
            ->assertViewHas('periodRows', fn ($rows) => $rows->where('kind', 'receipt')->sum('quantity_cl') === 35000)
            ->assertSee('الحركات خلال آخر 30 يومًا');
        $this->get('/inventory')->assertOk()->assertSee('متوفر')->assertSee('نافد');
    }
    public function test_audit_opens_posted_and_master_details_inline_and_closes_them(): void
    {
        $this->postFuelOperation('receipt', $this->a, '125');
        $this->postFuelOperation('issue', $this->a, '15');
        $posted = DB::table('audit_logs')->where('event', 'operation.posted')->orderBy('id')->pluck('id');
        $vehicle = DB::table('audit_logs')->where('entity_type', 'vehicles')->value('id');
        app(MasterDataService::class)->save($this->admin, 'locations', $this->point,
            ['name' => 'New site', 'address' => 'Test']);
        $edit = DB::table('audit_logs')->where('event', 'master.updated')->value('id');

        \Livewire\Livewire::test(\App\Livewire\Audits::class)
            ->call('inspect', $posted[0])
            ->assertSeeHtmlInOrder(['wire:key="changes-'.$posted[0].'"', 'وارد', '125.00 لتر', 'تبرع', 'master.created'])
            ->assertDontSee('request_hash')->assertDontSee('قبل التعديل')
            ->call('inspect', $posted[1])
            ->assertSee('صرف')->assertSee('15.00 لتر')->assertSee('Driver')->assertDontSee('125.00 لتر')
            ->call('inspect', $vehicle)->assertSee('رقم اللوحة')->assertSee('1234')->assertDontSee('plate_key')
            ->call('inspect', $edit)->assertSeeHtmlInOrder(['قبل التعديل', 'بعد التعديل', 'Site', 'New site'])
            ->assertDontSee('العنوان')->assertDontSee('updated_at')
            ->call('inspect', $edit)->assertSet('detail', null)->assertDontSee('New site')
            ->call('inspect', $vehicle)->set('event', 'operation.posted')->assertSet('detail', null);
    }

    public function test_audit_formats_settings_and_user_status_without_sensitive_values(): void
    {
        $audit = app(\App\Services\AuditService::class);
        $audit->append($this->admin, 'settings.updated', 'settings', 0,
            ['show_logo' => true], ['show_logo' => false, 'logo_path' => 'internal-logo.png']);
        $settings = DB::table('audit_logs')->max('id');
        $audit->append($this->admin, 'user.status', 'users', 3, ['is_active' => true], ['is_active' => false]);
        $status = DB::table('audit_logs')->max('id');
        $audit->append($this->admin, 'user.password_reset', 'users', 3, null, ['password_changed' => true]);

        \Livewire\Livewire::test(\App\Livewire\Audits::class)
            ->call('inspect', $settings)->assertSee('إظهار الشعار')->assertSee('شعار جديد')->assertDontSee('internal-logo.png')
            ->call('inspect', $status)->assertSeeHtmlInOrder(['الحالة', 'نشط', 'غير نشط'])
            ->call('inspect', DB::table('audit_logs')->max('id'))->assertSee('تم تغيير كلمة المرور')
            ->assertDontSee('password_changed');
    }
    public function test_audit_compares_only_changed_fields_for_each_correction(): void
    {
        $this->postFuelOperation('receipt', $this->a, '100');
        $id = DB::table('fuel_operations')->value('id');
        $input = $this->input('receipt', $this->b, '75.25') + ['reason' => 'Wrong quantity and donor'];
        $service = app(FuelOperationService::class);
        $service->post($this->admin, 'receipt', $input, (string) Str::uuid(), [], $id, 1);
        $first = DB::table('audit_logs')->where('event', 'operation.corrected')->value('id');
        $fuel = DB::table('fuel_types')->where('id', '!=', $this->fuel)->first();
        $input['fuel'] = $fuel->id;
        $input['method'] = 'purchase';
        $input['notes'] = 'Updated note';
        $service->post($this->admin, 'receipt', $input, (string) Str::uuid(), [], $id, 2);
        $second = DB::table('audit_logs')->where('event', 'operation.corrected')->max('id');

        \Livewire\Livewire::test(\App\Livewire\Audits::class)
            ->call('inspect', $first)
            ->assertSeeHtmlInOrder(['قبل التصحيح', 'بعد التصحيح', 'Donor A', 'Donor B', '100.00 لتر', '75.25 لتر'])
            ->assertDontSee('نوع الوقود')->assertDontSee('طريقة الحصول')->assertDontSee('request_hash')
            ->call('inspect', $second)
            ->assertSeeHtmlInOrder(['نوع الوقود', $fuel->name, 'تبرع', 'شراء', 'الملاحظات', 'Updated note'])
            ->assertDontSee('75.25 لتر')->assertDontSee('الجهة المانحة')->assertDontSee('request_key');
    }
    private User $admin; private int $a;private int $b;private int $fuel;private int $point;private int $vehicle;
    protected function setUp():void{parent::setUp();$this->seed();$this->withoutVite();$this->admin=$this->user('admin');$this->actingAs($this->admin);$m=app(MasterDataService::class);$this->a=$m->save($this->admin,'sources',null,['name'=>'Donor A']);$this->b=$m->save($this->admin,'sources',null,['name'=>'Donor B']);$this->fuel=DB::table('fuel_types')->where('code','diesel')->value('id');$this->point=$m->save($this->admin,'locations',null,['name'=>'Site','address'=>'Test']);$this->vehicle=$m->save($this->admin,'vehicles',null,['plate_number'=>'1234','responsible_person'=>'Driver','location_id'=>$this->point,'fuel_type_id'=>$this->fuel]);}
    private function user(string $role):User{$u=new User(['name'=>$role,'email'=>$role.'@example.test','password'=>'test-password-123']);$u->role_id=Role::where('code',$role)->value('id');$u->is_active=true;$u->save();return $u;}
    private function balance(int $source):int{return (int)DB::table('funding_balances')->where('funding_source_id',$source)->where('fuel_type_id',$this->fuel)->value('balance_cl');}
    private function input(string $kind,int $source,string $quantity):array{return ['date'=>now(config('fms.business_timezone'))->toDateString(),'source'=>$source,'fuel'=>$this->fuel,'location'=>$this->point,'asset_type'=>'vehicle','asset'=>$this->vehicle,'method'=>'donation','quantity'=>$quantity,'notes'=>''];}
    private function postFuelOperation(string $kind,int $source,string $quantity,?string $key=null,array $confirmed=[]):array{return app(FuelOperationService::class)->post($this->admin,$kind,$this->input($kind,$source,$quantity),$key??(string)Str::uuid(),$confirmed);}
    public function test_retry_is_idempotent_and_duplicate_needs_confirmation():void{$key=(string)Str::uuid();$first=$this->postFuelOperation('receipt',$this->a,'100',$key);$this->assertSame($first,$this->postFuelOperation('receipt',$this->a,'100',$key));$this->assertSame(10000,$this->balance($this->a));$key2=(string)Str::uuid();$result=$this->postFuelOperation('receipt',$this->a,'40',$key2);$this->assertArrayHasKey('warning',$result);$this->assertSame(10000,$this->balance($this->a));$this->postFuelOperation('receipt',$this->a,'40',$key2,array_column($result['warning'],'id'));$this->assertSame(14000,$this->balance($this->a));}
    public function test_issue_isolated_by_donor_and_warns_even_when_source_changes():void{$this->postFuelOperation('receipt',$this->a,'100');$this->postFuelOperation('receipt',$this->b,'200');$this->postFuelOperation('issue',$this->a,'30');$this->assertSame(7000,$this->balance($this->a));$this->assertSame(20000,$this->balance($this->b));$warning=$this->postFuelOperation('issue',$this->b,'20');$this->assertArrayHasKey('warning',$warning);$this->assertSame(20000,$this->balance($this->b));}
    public function test_insufficient_donor_stock_does_not_use_other_donor():void{$this->postFuelOperation('receipt',$this->a,'10');$this->postFuelOperation('receipt',$this->b,'200');try{$this->postFuelOperation('issue',$this->a,'11');$this->fail('Expected validation failure');}catch(ValidationException){$this->assertSame(1000,$this->balance($this->a));$this->assertSame(20000,$this->balance($this->b));$this->assertDatabaseCount('fuel_operations',2);}}
    public function test_correction_reverses_previous_effect_and_preserves_versions():void{$this->postFuelOperation('receipt',$this->a,'100');$this->postFuelOperation('receipt',$this->b,'80');$this->postFuelOperation('issue',$this->a,'30');$old=app(OperationQuery::class)->details()->where('o.kind','issue')->first();$input=$this->input('issue',$this->b,'20')+['reason'=>'Wrong donor'];app(FuelOperationService::class)->post($this->admin,'issue',$input,(string)Str::uuid(),[],$old->operation_id,$old->revision);$this->assertSame(10000,$this->balance($this->a));$this->assertSame(6000,$this->balance($this->b));$this->assertDatabaseCount('operation_versions',4);$this->assertDatabaseCount('stock_movements',5);}
    public function test_donor_report_and_consumption_filter():void{$this->postFuelOperation('receipt',$this->a,'100');$this->postFuelOperation('issue',$this->a,'30');$r=app(ReportService::class)->build(['report'=>'donor','source'=>$this->a,'fuel'=>$this->fuel]);$this->assertEquals(7000,$r['totals'][0]['closing']);$this->assertEquals(3000,$r['totals'][0]['out']);$r=app(ReportService::class)->build(['location'=>$this->point]);$this->assertNull($r['totals'][0]['closing']);}
    public function test_admin_can_open_all_modules():void{foreach(['/dashboard','/operations/receipt','/operations/issue','/operations/correction','/inventory','/reports','/master/vehicles','/users','/settings','/audit'] as $route)$this->get($route)->assertOk();}
    public function test_management_cannot_write_or_open_admin_modules():void{$this->actingAs($this->user('management'));foreach(['/operations/receipt','/operations/issue','/operations/correction','/users','/settings'] as $route)$this->get($route)->assertForbidden();foreach(['/dashboard','/inventory','/reports','/audit'] as $route)$this->get($route)->assertOk();}
}
