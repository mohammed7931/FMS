(() => {
    const root = document.documentElement;
    function read(key) {
        try { return localStorage.getItem(key); } catch { return null; }
    }
    function save(key, value) {
        try { localStorage.setItem(key, value); } catch { /* Private browsing */ }
    }
    root.dataset.theme = read('fms_theme') === 'light' ? 'light' : 'dark';

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelector('.theme-toggle').addEventListener('click', () => {
            root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
            save('fms_theme', root.dataset.theme);
        });
        document.querySelector('#show-password')?.addEventListener('click', event => {
            const field = document.querySelector('#password');
            field.type = field.type === 'password' ? 'text' : 'password';
            event.currentTarget.textContent = field.type === 'password' ? 'إظهار' : 'إخفاء';
        });

        const sidebar = document.querySelector('#sidebar');
        if (!sidebar) return;
        const toggle = document.querySelector('#sidebar-toggle');
        const shade = document.querySelector('.sidebar-backdrop');
        const mobile = matchMedia('(max-width: 1024px)');
        const main = document.querySelector('.main-area');
        const menu = document.querySelector('.user-menu');
        const groups = [...sidebar.querySelectorAll('.nav-group')];
        let compact = read('fms_sidebar_collapsed') === 'true';
        let drawer = false;

        function sync() {
            const collapsed = compact && !mobile.matches;
            toggle.setAttribute('aria-expanded', String(mobile.matches ? drawer : !collapsed));
            sidebar.classList.toggle('collapsed', collapsed);
            main.classList.toggle('sidebar-collapsed', collapsed);
            sidebar.classList.toggle('mobile-open', drawer);
            shade.classList.toggle('open', drawer);
            sidebar.inert = mobile.matches && !drawer;
            main.inert = drawer;
            root.classList.toggle('drawer-open', drawer);
            groups.forEach(group => {
                const closed = !collapsed && group.classList.contains('closed');
                group.querySelector('.nav-group-collapse').inert = closed;
                group.querySelector('button').setAttribute('aria-expanded', String(!closed));
            });
        }
        groups.forEach(group => {
            const button = group.querySelector('button');
            const key = 'fms_group_' + button.textContent.trim();
            group.classList.toggle('closed', read(key) === 'closed' && !group.querySelector('.active'));
            button.addEventListener('click', () => {
                save(key, group.classList.toggle('closed') ? 'closed' : 'open');
                sync();
            });
        });
        toggle.addEventListener('click', () => {
            if (mobile.matches) drawer = !drawer;
            else save('fms_sidebar_collapsed', compact = !compact);
            sync();
        });
        shade.addEventListener('click', () => { drawer = false; sync(); toggle.focus(); });
        mobile.addEventListener('change', () => { drawer = false; sync(); });
        document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.open = false; });
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape' || document.querySelector('dialog[open]')) return;
            if (menu.open) menu.open = false;
            else if (drawer) shade.click();
        });
        sync();
    });
})();
