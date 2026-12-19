<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>دخول | FMS</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-petroleum text-ink grid place-items-center p-4">
    <main class="panel w-full max-w-md space-y-6 p-6 sm:p-8" aria-labelledby="login-title">
        <header class="space-y-3 text-center">
            <x-brand size="large" class="mx-auto"/>
            <div>
                <h1 id="login-title" class="text-xl font-bold">نظام إدارة الوقود</h1>
                <p class="text-sm text-petrol">{{ app(\App\Services\SettingsService::class)->get('org_name_ar') }}</p>
                <p class="mt-1 text-xs text-petrol" lang="en" dir="ltr">Fuel Management System · FMS</p>
            </div>
        </header>

        <form method="post" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <p class="text-sm text-petrol">أدخل بيانات حسابك لتسجيل الدخول.</p>
            <div>
                <label for="email" class="text-sm font-medium">البريد الإلكتروني</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-petrol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                    </svg>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" dir="ltr" class="pr-10 text-left placeholder:text-petrol" placeholder="name@example.com" required autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')<p id="email-error" class="field-error mt-1" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="text-sm font-medium">كلمة المرور</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-petrol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/>
                    </svg>
                    <input id="password" name="password" type="password" class="pr-10 placeholder:text-petrol" placeholder="أدخل كلمة المرور" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                </div>
                @error('password')<p id="password-error" class="field-error mt-1" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn flex w-full items-center justify-center gap-2 py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-diesel">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M4 12h12m-4-4 4 4-4 4"/>
                </svg>
                تسجيل الدخول
            </button>
        </form>
        <p class="text-center text-xs text-petrol">الدخول للمستخدمين المصرح لهم فقط.</p>
    </main>
</body>
</html>
