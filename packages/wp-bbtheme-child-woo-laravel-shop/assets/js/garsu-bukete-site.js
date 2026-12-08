(() => {
    const dialog = document.getElementById('gb-install-dialog');
    if (dialog) {
        let installPrompt;
        const showInstructions = (platform) => {
            dialog.querySelectorAll('[data-gb-install-steps]').forEach((steps) => {
                steps.hidden = steps.dataset.gbInstallSteps !== platform;
            });
            dialog.showModal();
        };

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            installPrompt = event;
        });

        document.querySelectorAll('[data-gb-install]').forEach((button) => {
            button.addEventListener('click', async () => {
                const platform = button.dataset.gbInstall;
                if (platform === 'android' && installPrompt) {
                    const prompt = installPrompt;
                    installPrompt = null;
                    try {
                        await prompt.prompt();
                        return;
                    } catch (error) {
                        showInstructions(platform);
                        return;
                    }
                }
                showInstructions(platform);
            });
        });

        if ('serviceWorker' in navigator && window.isSecureContext) {
            navigator.serviceWorker.register(dialog.dataset.worker, { scope: dialog.dataset.scope }).catch(() => {});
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
