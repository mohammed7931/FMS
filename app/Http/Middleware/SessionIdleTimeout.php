<?php
namespace App\Http\Middleware;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SessionIdleTimeout {
    public function handle(Request $request,Closure $next){if($request->user()){$last=(int)$request->session()->get('fms_last_activity',time());$minutes=max(5,min(120,(int)app(SettingsService::class)->get('session_timeout_minutes')));if(time()-$last>$minutes*60){Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect()->route('login');}$request->session()->put('fms_last_activity',time());}return $next($request);}
}
