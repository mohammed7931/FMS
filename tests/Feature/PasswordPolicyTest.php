<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed();
        $user = new User(['name' => 'Admin test', 'email' => 'admin@example.test', 'password' => 'test-initial-long-password']);
        $user->role_id = Role::where('code', 'admin')->value('id');
        $user->is_active = true;
        $user->save();
        return $user;
    }

    public function test_local_testing_policy_accepts_six_characters(): void
    {
        $admin = $this->admin();
        $this->assertSame(6, config('fms.password_min_length'));
        app(UserService::class)->save($admin, null, [
            'name' => 'Test officer', 'email' => 'officer@example.test', 'role' => 'fuel_officer',
            'password' => 'xY4zK9', 'password_confirmation' => 'xY4zK9',
        ]);
        $user = User::where('email', 'officer@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('xY4zK9', $user->password));
        $this->assertNotSame('xY4zK9', $user->password);
    }

    public function test_service_rejects_five_characters(): void
    {
        $admin = $this->admin();
        $this->expectException(ValidationException::class);
        app(UserService::class)->save($admin, null, [
            'name' => 'Test officer', 'email' => 'officer@example.test', 'role' => 'fuel_officer',
            'password' => 'abcde', 'password_confirmation' => 'abcde',
        ]);
    }

    public function test_reset_command_sets_password_and_invalidates_db_sessions(): void
    {
        $admin = $this->admin();
        DB::table('sessions')->insert([
            'id' => 'test-session', 'user_id' => $admin->id,
            'payload' => 'test', 'last_activity' => time(),
        ]);
        $this->artisan('fms:reset-password', ['email' => $admin->email])
            ->expectsQuestion('Password (at least 6 characters)', 'xY4zK9')
            ->expectsQuestion('Confirm password', 'xY4zK9')
            ->expectsOutput('Password updated successfully.')
            ->assertSuccessful();
        $updated = $admin->fresh();
        $this->assertTrue(Hash::check('xY4zK9', $updated->password));
        $this->assertSame($admin->role_id, $updated->role_id);
        $this->assertTrue($updated->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'test-session']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.password_reset', 'entity_id' => $admin->id]);
    }

    public function test_stronger_configured_policy_is_shared_by_account_service(): void
    {
        $admin = $this->admin();
        config(['fms.password_min_length' => 15]);
        $this->expectException(ValidationException::class);
        app(UserService::class)->save($admin, null, [
            'name' => 'Test officer', 'email' => 'officer@example.test', 'role' => 'fuel_officer',
            'password' => 'xY4zK9', 'password_confirmation' => 'xY4zK9',
        ]);
    }
}
