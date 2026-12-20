<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SessionIdleTimeout {
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()) {
            $last = (int) $request->session()->get('fms_last_activity', time());
            if (time() - $last >= config('session.lifetime') * 60) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($request->routeIs('session.status')) {
                    return $next($request);
                }
                if ($request->hasHeader('X-Livewire') || $request->expectsJson()) {
                    return response()->json(['expired' => true], 401);
                }
                return redirect()->route('login');
            }
            $request->session()->put('fms_last_activity', time());
        }
        return $next($request);
    }
}
