@props(['size'=>'normal'])
@php($branding=app(\App\Services\SettingsService::class)->all())
<div {{ $attributes->merge(['class'=>'brand-circle '.($size==='large'?'brand-large':'')]) }}>@if($branding['logo_path'])<img src="{{ route('brand.logo') }}" alt="شعار المؤسسة">@else<x-icon name="fuel"/>@endif</div>
