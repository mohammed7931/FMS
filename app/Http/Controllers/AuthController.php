<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class AuthController
{
    public function store(Request $request)
    {
        $data = $request->validate(['email'=>'required|email|max:254','password'=>'required|string|max:128']);
        $data['email'] = Str::lower(trim($data['email']));
        $key = 'login:'.hash('sha256',$data['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key,5)) throw ValidationException::withMessages(['email'=>'محاولات كثيرة، حاول بعد دقيقة.']);
        if (strlen($data['password'])>72 || !Auth::attempt($data+['is_active'=>true])) {
            RateLimiter::hit($key,60);
            throw ValidationException::withMessages(['email'=>'بيانات الدخول غير صحيحة.']);
        }
        RateLimiter::clear($key); $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }
    public function destroy(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
