<dialog id="session-prompt" aria-labelledby="session-heading"
        data-status="{{ route('session.status') }}" data-login="{{ route('login') }}"
        data-user="{{ auth()->id() }}" data-email="{{ auth()->user()->email }}"
        data-seconds="{{ config('session.lifetime') * 60 }}">
    <form method="dialog" class="panel space-y-4">
        <h2 id="session-heading" class="text-xl font-bold"></h2>
        <p data-message role="status"></p>
        <div data-auth hidden>
            <input type="hidden" autocomplete="username" value="{{ auth()->user()->email }}">
            <label for="resume-password">كلمة المرور</label>
            <input id="resume-password" type="password" dir="ltr" autocomplete="current-password" disabled required>
        </div>
        <p data-error role="alert" class="field-error"></p>
        <div class="flex gap-2">
            <button type="submit" class="btn">إكمال الجلسة</button>
            <button type="button" class="btn-secondary" data-exit>خروج</button>
        </div>
    </form>
</dialog>
<style>
    #session-prompt { margin: auto; width: min(92vw, 26rem); color: #f4f5f6; background: #20262b; border-radius: 1rem; }
    #session-prompt::backdrop { background: rgb(10 14 18 / 85%); backdrop-filter: blur(8px); }
</style>
<script src="{{ asset('fms/session-prompt.js') }}"></script>
