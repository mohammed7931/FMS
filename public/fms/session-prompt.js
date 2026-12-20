(() => {
    const dialog = document.getElementById('session-prompt');
    const config = dialog.dataset;
    const logout = document.getElementById('fms-logout');
    const password = dialog.querySelector('#resume-password');
    const error = dialog.querySelector('[data-error]');
    const message = dialog.querySelector('[data-message]');
    const heading = dialog.querySelector('h2');
    let deadline, timer, busy = false, interrupted = false;

    function show(expired) {
        heading.textContent = expired ? 'انتهت الجلسة' : 'الجلسة على وشك الانتهاء';
        message.textContent = 'هل تريد إكمال الجلسة والبقاء في هذه الصفحة أم الخروج؟';
        if (!dialog.open) dialog.showModal();
    }

    function checkTime() {
        clearTimeout(timer);
        const remaining = deadline - Date.now();
        if (remaining <= 0) {
            if (password.disabled) show(true);
        } else if (remaining <= 60000) {
            if (!dialog.open) show(false);
            timer = setTimeout(checkTime, remaining);
        } else {
            timer = setTimeout(checkTime, remaining - 60000);
        }
    }

    function resetTimer() {
        deadline = Date.now() + Number(config.seconds) * 1000;
        checkTime();
    }

    document.addEventListener('livewire:init', () => {
        Livewire.hook('request', ({succeed, fail}) => {
            succeed(() => { if (!dialog.open) resetTimer(); });
            fail(({status, preventDefault}) => {
                if (status !== 419 && status !== 401) return;
                preventDefault();
                interrupted = true;
                show(true);
            });
        });
    });

    async function session(secret) {
        const options = {headers: {Accept: 'application/json'}, cache: 'no-store', redirect: 'error'};
        if (secret) {
            options.method = 'POST';
            options.body = new URLSearchParams({
                _token: logout.elements._token.value, email: config.email, password: secret,
            });
        }
        const response = await fetch(secret ? config.login : config.status, options);
        if (response.status === 422) {
            const {errors} = await response.json();
            error.textContent = errors.email?.[0] || errors.password?.[0];
            password.focus();
            return;
        }
        if (response.status === 419) {
            password.disabled = true;
            dialog.querySelector('[data-auth]').hidden = true;
            error.textContent = 'انتهت مهلة التأكيد. اضغط إكمال الجلسة مرة أخرى.';
            return;
        }
        if (!response.ok) throw new Error();
        return response.json();
    }

    async function handle(exit) {
        if (busy) return;
        busy = true;
        error.textContent = '';
        const buttons = dialog.querySelectorAll('button');
        buttons.forEach(button => button.disabled = true);
        try {
            const secret = exit || password.disabled ? '' : password.value;
            password.value = '';
            const data = await session(secret);
            if (!data) return;
            if (data.user !== null && String(data.user) !== config.user) {
                location.replace(config.login);
                return;
            }
            logout.elements._token.value = data.token;
            document.querySelector('meta[name="csrf-token"]').content = data.token;
            if (exit) {
                if (data.user === null) location.replace(config.login);
                else logout.submit();
                return;
            }
            if (data.user === null) {
                show(true);
                message.textContent = 'أدخل كلمة المرور لمتابعة العمل في نفس الصفحة.';
                dialog.querySelector('[data-auth]').hidden = false;
                password.disabled = false;
                password.focus();
                return;
            }
            password.disabled = true;
            dialog.querySelector('[data-auth]').hidden = true;
            dialog.close();
            config.seconds = data.lifetime;
            resetTimer();
            if (interrupted) {
                interrupted = false;
                window.alert('تم استئناف الجلسة. لم يُنفّذ الطلب السابق، يرجى المحاولة مرة أخرى.');
            }
        } catch {
            if (!dialog.open) show(Date.now() >= deadline);
            error.textContent = 'تعذّر الاتصال بالخادم. حاول مرة أخرى.';
        } finally {
            busy = false;
            buttons.forEach(button => button.disabled = false);
        }
    }

    dialog.addEventListener('cancel', event => event.preventDefault());
    dialog.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        handle(false);
    });
    dialog.querySelector('[data-exit]').addEventListener('click', () => handle(true));
    logout.addEventListener('submit', event => {
        event.preventDefault();
        handle(true);
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) checkTime(); });
    resetTimer();
})();
