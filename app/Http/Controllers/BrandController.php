<?php
namespace App\Http\Controllers;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;
class BrandController {
    public function show(SettingsService $settings){$path=$settings->get('logo_path');abort_unless(is_string($path)&&preg_match('#\Afms-brand/[a-zA-Z0-9]+\.(png|jpg|jpeg|webp)\z#',$path)&&Storage::disk('local')->exists($path),404);$mime=Storage::disk('local')->mimeType($path);abort_unless(in_array($mime,['image/png','image/jpeg','image/webp'],true),404);return response()->file(Storage::disk('local')->path($path),['Content-Type'=>$mime,'Cache-Control'=>'no-store']);}
}
