<?php
use App\Http\Controllers\{AuthController,BrandController,ReportController};
use App\Http\Middleware\EnsureActiveUser;
use App\Livewire\{Dashboard,MasterData,Operations,Inventory,Reports,Users,Settings,Audits};
use Illuminate\Support\Facades\Route;
Route::redirect('/','/dashboard');
Route::get('/session/status', [AuthController::class, 'status'])->name('session.status');
Route::get('/brand/logo',[BrandController::class,'show'])->name('brand.logo');
Route::middleware('guest')->group(function(){Route::view('/login','auth.login')->name('login');Route::post('/login',[AuthController::class,'store'])->middleware('throttle:20,1')->name('login.store');});
Route::post('/logout',[AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth',EnsureActiveUser::class,'can:fms.view'])->group(function(){
    Route::get('/dashboard',Dashboard::class)->name('dashboard');
    Route::get('/master/{section}',MasterData::class)->whereIn('section',['locations','vehicles','generators','sources'])->middleware('can:fms.master')->name('master');
    Route::get('/operations/{mode}',Operations::class)->whereIn('mode',['receipt','issue','correction'])->name('operations');
    Route::get('/inventory',Inventory::class)->name('inventory');Route::get('/reports',Reports::class)->name('reports');
    Route::get('/reports/print',[ReportController::class,'print'])->name('reports.print');Route::get('/reports/excel',[ReportController::class,'excel'])->name('reports.excel');
    Route::get('/users',Users::class)->middleware('can:fms.admin')->name('users');Route::get('/settings',Settings::class)->middleware('can:fms.admin')->name('settings');Route::get('/audit',Audits::class)->middleware('can:fms.audit')->name('audit');
});
