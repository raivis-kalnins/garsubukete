(() => {
    // On tablet and mobile, let visitors read the entire footer without
    // the fixed quote button obscuring delivery methods or legal links.
    const storeFooter = document.querySelector('.gb-footer');
    if (storeFooter && 'IntersectionObserver' in window) {
        const quoteObserver = new IntersectionObserver((entries) => {
            document.body.classList.toggle('gb-footer-visible', entries[0].isIntersecting);
        }, { threshold: 0, rootMargin: '0px 0px -8px 0px' });
        quoteObserver.observe(storeFooter);
    }
    const dialog = document.getElementById('gb-install-dialog');
    if (dialog) {
        let installPrompt;
        let installationComplete = false;
        const standalone = window.matchMedia('(display-mode: standalone)');
        const isLocalDevelopment = window.location.hostname.endsWith('.localhost') || window.location.hostname === 'localhost';
        const apple = /iPad|iPhone|iPod/.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const android = /Android/i.test(navigator.userAgent);
        const mobileButton = document.querySelector('[data-gb-install="auto"]');
        const footerControls = document.querySelector('.gb-footer-install');
        const updateControls = () => {
            const installed = installationComplete || standalone.matches || navigator.standalone === true;
            if (mobileButton) mobileButton.hidden = installed || (!apple && !android && !installPrompt);
            if (footerControls) footerControls.hidden = installed;
        };
        const showInstructions = (platform) => {
            dialog.querySelectorAll('[data-gb-install-steps]').forEach((steps) => {
                steps.hidden = steps.dataset.gbInstallSteps !== platform;
            });
            const hint = dialog.querySelector('[data-gb-install-hint]');
            if (hint) {
                hint.textContent = isLocalDevelopment
                    ? (document.documentElement.lang?.startsWith('ru') ? 'Локальный адрес работает только на компьютере. Для установки на телефоне откройте HTTPS-сайт.' :
                        document.documentElement.lang?.startsWith('en') ? 'Localhost is for desktop testing. Open the HTTPS website on your phone to install.' :
                        'Lokālais .localhost domēns paredzēts testēšanai datorā. Instalēšanai tālrunī atver HTTPS vietni.')
                    : '';
                hint.hidden = !hint.textContent;
            }
            if (typeof dialog.showModal === 'function') dialog.showModal();
            else dialog.setAttribute('open', '');
        };

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            installPrompt = event;
            updateControls();
        });
        window.addEventListener('appinstalled', () => {
            installationComplete = true;
            installPrompt = null;
            updateControls();
        });
        standalone.addEventListener?.('change', updateControls);
        updateControls();

        document.querySelectorAll('[data-gb-install]').forEach((button) => {
            button.addEventListener('click', async () => {
                const platform = button.dataset.gbInstall === 'auto' ? (apple ? 'apple' : 'android') : button.dataset.gbInstall;
                if (platform === 'android' && installPrompt) {
                    const prompt = installPrompt;
                    installPrompt = null;
                    try {
                        await prompt.prompt();
                        const choice = await prompt.userChoice;
                        if (choice && choice.outcome === 'accepted') installationComplete = true;
                        updateControls();
                        return;
                    } catch (error) {
                        showInstructions(platform);
                        return;
                    }
                }
                showInstructions(platform);
            });
        });

        if ('serviceWorker' in navigator && window.isSecureContext && dialog.dataset.worker && dialog.dataset.scope) {
            navigator.serviceWorker.register(dialog.dataset.worker, { scope: dialog.dataset.scope })
                .catch((error) => {
                    if (isLocalDevelopment) console.warn('Garšu buķete PWA service worker:', error);
                });
        }
    }

    const renderOnReady = (render) => {
        if (window.gbStoreCaptchaLoaded) render();
        else document.addEventListener('gb-store-captcha-ready', render, { once: true });
    };
    renderOnReady(() => window.wpbbHcaptchaOnLoad?.());

    document.querySelectorAll('[data-gb-form-captcha]').forEach((captcha) => {
        const form = captcha.closest('form');
        const status = captcha.nextElementSibling;
        const showStatus = (message) => {
            status.textContent = message;
            status.hidden = false;
        };
        let widgetId;
        const showUnavailable = () => showStatus(captcha.dataset.unavailable);
        const timeout = window.setTimeout(showUnavailable, 12000);
        renderOnReady(() => {
            window.clearTimeout(timeout);
            status.hidden = true;
            try {
                widgetId = window.hcaptcha.render(captcha, {
                    sitekey: captcha.dataset.gbFormCaptcha,
                    size: captcha.clientWidth < 303 ? 'compact' : 'normal',
                    callback: () => { status.hidden = true; },
                    'expired-callback': () => showStatus(captcha.dataset.required),
                    'error-callback': showUnavailable,
                });
            } catch (error) {
                showUnavailable();
            }
        });

        form.addEventListener('submit', (event) => {
            if (widgetId !== undefined && window.hcaptcha.getResponse(widgetId)) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            showStatus(widgetId === undefined ? captcha.dataset.unavailable : captcha.dataset.required);
        }, true);

        if (form.matches('.woocommerce-checkout') && window.jQuery) {
            window.jQuery(document.body).on('checkout_error', () => {
                if (widgetId !== undefined) window.hcaptcha.reset(widgetId);
            });
        }
    });
})();
