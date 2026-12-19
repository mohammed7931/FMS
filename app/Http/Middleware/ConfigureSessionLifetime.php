<?php
namespace App\Http\Middleware;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
class ConfigureSessionLifetime {
    public function handle(Request $request,Closure $next){if(Schema::hasTable('settings'))config(['session.lifetime'=>max(5,min(120,(int)app(SettingsService::class)->get('session_timeout_minutes')))]);return $next($request);}
}
