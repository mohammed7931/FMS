<?php
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
// Share the same account validation for all supported roles.
$createAccount = static function (?string $fixedRole = null): \Closure {
    return function () use ($fixedRole) {
    $code = $fixedRole ?? (string) $this->argument('role');
    if (!in_array($code, ['admin', 'fuel_officer', 'management'], true) || ($fixedRole === null && $code === 'admin')) {
        $this->error('Use fuel_officer or management. Use fms:create-admin for administrators.');
        return 1;
    }
    $role = Role::where('code', $code)->first();
    if (!$role) { $this->error('Role not found. Run php artisan migrate --seed first.'); return 1; }
    $name = trim((string) $this->ask($code === 'admin' ? 'Admin name' : 'Name'));
    $email = Str::lower(trim((string)$this->ask($code === 'admin' ? 'Admin email' : 'Email')));
    $min = (int) config('fms.password_min_length', 15);
    $password = $this->secret("Password (at least {$min} characters)");
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(compact('name','email','password','confirmation'), [
        'name'=>'required|string|max:150','email'=>'required|email|max:254|unique:users,email',
        'password'=>['required','string','min:'.$min,'max:72'],'confirmation'=>'required|same:password',
    ]);
    if (is_string($password) && strlen($password)>72) { $this->error('Password must not exceed 72 bytes for bcrypt.'); return 1; }
    if ($validator->fails()) { foreach ($validator->errors()->all() as $error) $this->error($error); return 1; }
    $user = new User(compact('name','email','password'));
    $user->role_id=$role->id; $user->is_active=true; $user->save();
    $this->info($code === 'admin' ? 'Admin created.' : 'User created: '.$code);
    return 0;
    };
};

Artisan::command('fms:create-admin', $createAccount('admin'))
    ->purpose('Create an administrator without default credentials');
Artisan::command('fms:create-user {role}', $createAccount())
    ->purpose('Create a fuel officer or management user without default credentials');

// CLI-only recovery for an existing account; never changes the account role or status.
Artisan::command('fms:reset-password {email}', function () {
    $email = Str::lower(trim((string) $this->argument('email')));
    $user = User::where('email', $email)->first();
    if (!$user) {
        $this->error('User not found.');
        return 1;
    }

    $min = (int) config('fms.password_min_length', 15);
    $password = $this->secret("Password (at least {$min} characters)");
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(compact('password', 'confirmation'), [
        'password' => ['required', 'string', 'min:'.$min, 'max:72'],
        'confirmation' => ['required', 'same:password'],
    ]);

    if ($validator->fails() || (is_string($password) && strlen($password) > 72)) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }
        if (is_string($password) && strlen($password) > 72) {
            $this->error('Password must not exceed 72 bytes for bcrypt.');
        }
        return 1;
    }

    // Hash before opening the transaction to avoid holding the database write lock unnecessarily.
    $hash = Hash::make($password);
    DB::transaction(function () use ($user, $hash) {
        $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        $account->password = $hash;
        $account->remember_token = null;
        $account->save();
        DB::table('sessions')->where('user_id', $account->id)->delete();
        DB::table('audit_logs')->insert([
            'actor_id' => null,
            'actor_snapshot' => 'Authorized local CLI',
            'event' => 'user.password_reset',
            'entity_type' => 'users',
            'entity_id' => $account->id,
            'before_data' => null,
            'after_data' => json_encode(['password_changed' => true], JSON_THROW_ON_ERROR),
            'reason' => 'Password reset from console',
            'created_at' => now(),
        ]);
    }, 3);
    $this->info('Password updated successfully.');
    return 0;
})->purpose('Reset an existing account password and invalidate its database sessions');

Artisan::command('fms:backup',function(){try{$file=app(\App\Services\BackupService::class)->create();$this->info('Encrypted local backup: '.$file);return 0;}catch(\Throwable $e){$this->error($e->getMessage());return 1;}})->purpose('Create an encrypted SQLite development backup');
\Illuminate\Support\Facades\Schedule::command('fms:backup')->daily()->withoutOverlapping()->when(fn()=>config('database.default')==='sqlite');
