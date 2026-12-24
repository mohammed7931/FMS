<?php
namespace Tests\Feature;
use App\Models\{User,Role};
use App\Services\MasterDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class FoundationTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); $this->withoutVite(); }
    private function actor(string $role,bool $active=true): User {
        $user=new User(['name'=>'Test User','email'=>$role.'@example.test','password'=>'test-password-123']);
        $user->role_id=Role::where('code',$role)->value('id'); $user->is_active=$active; $user->save(); return $user;
    }
    public function test_guest_cannot_view_dashboard(): void { $this->get('/dashboard')->assertRedirect('/login'); }
    public function test_redesigned_navigation_respects_staff_permissions(): void
    {
        $this->actingAs($this->actor('management'))->get('/dashboard')
            ->assertOk()->assertSee('تبديل المظهر')->assertSee('سجل التدقيق')
            ->assertSee('مخزون منخفض')->assertSee('لا يوجد رصيد متاح')
            ->assertDontSee('تسجيل وقود وارد')->assertDontSee('تصحيح العمليات')
            ->assertDontSee('href="'.route('settings').'"', false);

        $this->actingAs($this->actor('fuel_officer'))->get('/dashboard')
            ->assertOk()->assertSee('تسجيل وقود وارد')->assertSee('النقاط والمواقع')
            ->assertDontSee('تصحيح العمليات')->assertDontSee('سجل التدقيق');
    }
    public function test_session_prompt_can_resume_without_navigation(): void
    {
        $user = $this->actor('admin');
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('إكمال الجلسة');
        $this->getJson('/session/status')->assertOk()->assertJsonPath('user', $user->id);
        $this->withSession(['fms_last_activity' => time() - 7300])
            ->getJson('/session/status')->assertOk()->assertJsonPath('user', null)
            ->assertJsonStructure(['token', 'lifetime']);
        $this->assertGuest();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable();
        $this->assertGuest();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'test-password-123'])
            ->assertOk()->assertJsonPath('user', $user->id)->assertJsonPath('token', csrf_token());
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_idle_livewire_request_stops_before_processing(): void
    {
        $this->actingAs($this->actor('admin'))->withSession(['fms_last_activity' => time() - 7300])
            ->withHeader('X-Livewire', '')->post('/livewire/update')
            ->assertUnauthorized()->assertJsonPath('expired', true);
        $this->assertGuest();
    }
    public function test_management_cannot_access_master(): void { $this->actingAs($this->actor('management'))->get('/master/sources')->assertForbidden(); }
    public function test_management_cannot_call_service(): void { $this->expectException(AuthorizationException::class); app(MasterDataService::class)->save($this->actor('management'),'sources',null,['name'=>'Donor']); }
    public function test_disabled_user_cannot_log_in(): void { $user=$this->actor('admin',false); $this->post('/login',['email'=>$user->email,'password'=>'test-password-123'])->assertSessionHasErrors('email'); $this->assertGuest(); }
    public function test_donor_creates_two_zero_balances_and_audit(): void { $id=app(MasterDataService::class)->save($this->actor('fuel_officer'),'sources',null,['name'=>'Donor']); $this->assertSame(2,DB::table('funding_balances')->where('funding_source_id',$id)->where('balance_cl',0)->count()); $this->assertDatabaseHas('audit_logs',['entity_type'=>'funding_sources','entity_id'=>$id,'event'=>'master.created']); }
    public function test_no_projects_table(): void { $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('projects')); }
}
