import 'bootstrap/dist/js/bootstrap.bundle.min.js';

const themeStorageKey = 'teamboard.theme';
const themeToggle = document.querySelector('[data-theme-toggle]');
const setTheme = (theme) => {
    const isDark = theme === 'dark';
    const root = document.documentElement;

    root.dataset.theme = isDark ? 'dark' : 'light';
    root.dataset.bsTheme = isDark ? 'dark' : 'light';

    if (themeToggle instanceof HTMLButtonElement) {
        const label = isDark ? 'Switch to light mode' : 'Switch to dark mode';
        const darkIcon = themeToggle.querySelector('[data-theme-icon="dark"]');
        const lightIcon = themeToggle.querySelector('[data-theme-icon="light"]');

        themeToggle.setAttribute('aria-label', label);
        themeToggle.setAttribute('title', label);
        themeToggle.setAttribute('aria-pressed', String(isDark));

        if (darkIcon instanceof SVGSVGElement && lightIcon instanceof SVGSVGElement) {
            darkIcon.toggleAttribute('hidden', isDark);
            lightIcon.toggleAttribute('hidden', !isDark);
        }
    }
};

const savedTheme = localStorage.getItem(themeStorageKey);
setTheme(savedTheme === 'dark' ? 'dark' : 'light');

if (themeToggle instanceof HTMLButtonElement) {
    themeToggle.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

        setTheme(nextTheme);
        localStorage.setItem(themeStorageKey, nextTheme);
    });
}

const pendingLoginPasswordKey = 'teamboard.login.pending-password';
const loginForm = document.querySelector('[data-login-form]');

if (loginForm instanceof HTMLFormElement) {
    const passwordInput = loginForm.querySelector('input[name="password"]');

    if (passwordInput instanceof HTMLInputElement) {
        if (loginForm.dataset.loginFailed === 'true') {
            passwordInput.value = sessionStorage.getItem(pendingLoginPasswordKey) ?? '';
        }

        sessionStorage.removeItem(pendingLoginPasswordKey);
        loginForm.addEventListener('submit', () => {
            if (passwordInput.value) {
                sessionStorage.setItem(pendingLoginPasswordKey, passwordInput.value);
            } else {
                sessionStorage.removeItem(pendingLoginPasswordKey);
            }
        });
    }
} else {
    sessionStorage.removeItem(pendingLoginPasswordKey);
}

const sidebarScrollPositionKey = 'teamboard.sidebar.scroll-position';
const sidebarOpenAfterNavigationKey = 'teamboard.sidebar.open-after-navigation';
const sidebarScrollArea = document.querySelector('[data-sidebar-scroll]');
const sidebar = document.querySelector('#appSidebar');
const restoreSidebarAfterNavigation = sessionStorage.getItem(sidebarOpenAfterNavigationKey) === 'true';
sessionStorage.removeItem(sidebarOpenAfterNavigationKey);

if (restoreSidebarAfterNavigation && window.matchMedia('(max-width: 991.98px)').matches) {
    const sidebarToggle = document.querySelector('[data-bs-toggle="offcanvas"][data-bs-target="#appSidebar"]');

    if (sidebarToggle instanceof HTMLButtonElement) {
        requestAnimationFrame(() => sidebarToggle.click());
    }
}

if (sidebar instanceof HTMLElement) {
    sidebar.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (
            !link
            || event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || link.getAttribute('target') === '_blank'
            || !window.matchMedia('(max-width: 991.98px)').matches
            || new URL(link.href, window.location.href).origin !== window.location.origin
        ) {
            return;
        }

        sessionStorage.setItem(sidebarOpenAfterNavigationKey, 'true');
    });
}

if (sidebarScrollArea instanceof HTMLElement) {
    const savedScrollPosition = sessionStorage.getItem(sidebarScrollPositionKey);

    if (savedScrollPosition !== null) {
        const scrollPosition = Number(savedScrollPosition);

        if (Number.isFinite(scrollPosition)) {
            requestAnimationFrame(() => {
                sidebarScrollArea.scrollTop = scrollPosition;
            });
        }
    }

    sessionStorage.removeItem(sidebarScrollPositionKey);

    sidebarScrollArea.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const link = event.target.closest('a.sidebar-link');

        if (
            !link
            || event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
        ) {
            return;
        }

        sessionStorage.setItem(sidebarScrollPositionKey, String(sidebarScrollArea.scrollTop));
    });
} else {
    sessionStorage.removeItem(sidebarScrollPositionKey);
}

const departmentSelect = document.querySelector('[data-reporting-department-select]');
const reportingManagerSelect = document.querySelector('[data-reporting-manager-select]');

if (departmentSelect instanceof HTMLSelectElement && reportingManagerSelect instanceof HTMLSelectElement) {
    const filterReportingManagers = () => {
        const departmentId = departmentSelect.value;

        for (const option of reportingManagerSelect.options) {
            if (!option.value) {
                continue;
            }

            option.hidden = option.dataset.departmentId !== departmentId;

            if (option.selected && option.hidden) {
                reportingManagerSelect.value = '';
            }
        }

        reportingManagerSelect.disabled = departmentId === '';
    };

    departmentSelect.addEventListener('change', filterReportingManagers);
    filterReportingManagers();
}

for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
    if (!(toggle instanceof HTMLButtonElement)) {
        continue;
    }

    const inputId = toggle.getAttribute('aria-controls');
    const passwordInput = inputId ? document.getElementById(inputId) : null;

    if (!(passwordInput instanceof HTMLInputElement)) {
        continue;
    }

    const showPasswordIcon = toggle.querySelector('[data-password-icon="show"]');
    const hidePasswordIcon = toggle.querySelector('[data-password-icon="hide"]');

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const shouldShowPassword = passwordInput.type === 'password';
        passwordInput.type = shouldShowPassword ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(shouldShowPassword));
        const label = shouldShowPassword ? 'Hide password' : 'Show password';
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
        if (showPasswordIcon instanceof SVGSVGElement && hidePasswordIcon instanceof SVGSVGElement) {
            showPasswordIcon.toggleAttribute('hidden', shouldShowPassword);
            hidePasswordIcon.toggleAttribute('hidden', !shouldShowPassword);
        }
        passwordInput.focus();
    });
}

const chatThread = document.querySelector('[data-chat-thread]');

if (chatThread) {
    const messagesContainer = chatThread.querySelector('[data-chat-messages]');
    const status = chatThread.querySelector('[data-chat-status]');
    const pollUrl = chatThread.dataset.pollUrl;
    let lastMessageId = Number(chatThread.dataset.lastMessageId ?? 0);

    const appendMessage = (message) => {
        if (!messagesContainer) {
            return;
        }

        messagesContainer.querySelector('[data-chat-empty]')?.remove();

        const row = document.createElement('article');
        row.className = `chat-message-row${message.is_mine ? ' is-mine' : ''}`;

        const avatar = document.createElement('span');
        avatar.className = `user-avatar user-avatar-tiny avatar-tone-${Math.abs(message.sender_id) % 6}`;
        avatar.setAttribute('aria-hidden', 'true');

        if (message.sender_photo_url) {
            const image = document.createElement('img');
            image.src = message.sender_photo_url;
            image.alt = '';
            image.loading = 'lazy';
            avatar.append(image);
        } else {
            const initials = document.createElement('span');
            initials.textContent = message.sender_initials;
            avatar.append(initials);
        }

        const bubble = document.createElement('div');
        bubble.className = 'chat-message-bubble';

        const meta = document.createElement('div');
        meta.className = 'chat-message-meta';
        if (!message.is_mine) {
            const sender = document.createElement('strong');
            sender.textContent = message.sender_name;
            meta.append(sender);
        }

        const time = document.createElement('time');
        time.textContent = message.sent_at;
        meta.append(time);

        const body = document.createElement('p');
        body.textContent = message.body;
        bubble.append(meta, body);
        row.append(avatar, bubble);
        messagesContainer.append(row);
    };

    const pollForMessages = async () => {
        if (!pollUrl || !messagesContainer) {
            return;
        }

        if (document.hidden) {
            window.setTimeout(pollForMessages, 8000);
            return;
        }

        try {
            const wasNearBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 120;
            const url = new URL(pollUrl, window.location.origin);
            url.searchParams.set('after_id', String(lastMessageId));

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Message polling returned ${response.status}`);
            }

            const payload = await response.json();

            for (const message of payload.messages) {
                appendMessage(message);
                lastMessageId = Math.max(lastMessageId, Number(message.id));
            }

            if (payload.messages.length > 0 && wasNearBottom) {
                messagesContainer.scrollTo({
                    top: messagesContainer.scrollHeight,
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                });
            }

            status?.classList.remove('is-offline');
            if (status) {
                status.textContent = 'Updated just now';
            }
        } catch {
            status?.classList.add('is-offline');
            if (status) {
                status.textContent = 'Connection paused · retrying';
            }
        }

        window.setTimeout(pollForMessages, 8000);
    };

    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    window.setTimeout(pollForMessages, 8000);
}
