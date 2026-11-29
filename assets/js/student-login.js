
document.addEventListener("DOMContentLoaded", () => {

    const get = id => document.getElementById(id);

    const refreshIcons = () => {
        window.lucide?.createIcons();
    };

    refreshIcons();

    // ======================================
    // THEME TOGGLE
    // ======================================

    get("student-theme-toggle")?.addEventListener(
        "click",
        () => {

            const dark = document.documentElement
                .classList.toggle("dark");

            try {

                localStorage.setItem(
                    "theme",
                    dark ? "dark" : "light"
                );

            } catch (error) { }

        }
    );

    const form = get("student-login-form");

    const configElement = get("student-login-config");

    if (!form || !configElement) return;

    const config = JSON.parse(
        configElement.textContent
    );

    const username = get("username");

    const password = get("password");

    const passwordToggle = get(
        "student-password-toggle"
    );

    const feedback = get(
        "student-login-feedback"
    );

    const submit = get(
        "student-login-submit"
    );

    let busy = false;

    // ======================================
    // PASSWORD VISIBILITY
    // ======================================

    passwordToggle.addEventListener("click", () => {

        const visible = password.type === "password";

        password.type = visible
            ? "text"
            : "password";

        passwordToggle.setAttribute(
            "aria-pressed",
            String(visible)
        );

        passwordToggle.setAttribute(
            "aria-label",
            visible
                ? config.hidePassword
                : config.showPassword
        );

        const icon = document.createElement("i");

        icon.setAttribute(
            "data-lucide",
            visible ? "eye-off" : "eye"
        );

        passwordToggle.replaceChildren(icon);

        refreshIcons();

    });

    // ======================================
    // FEEDBACK MESSAGE
    // ======================================

    const showFeedback = (message, type) => {

        feedback.textContent = message;

        feedback.dataset.type = type;

        feedback.hidden = false;

        feedback.setAttribute(
            "role",
            type === "error"
                ? "alert"
                : "status"
        );

    };

    // ======================================
    // LOADING STATE
    // ======================================

    const setLoading = loading => {

        busy = loading;

        submit.disabled = loading;

        username.readOnly = loading;

        password.readOnly = loading;

        passwordToggle.disabled = loading;

        form.setAttribute(
            "aria-busy",
            String(loading)
        );

        get("student-submit-text").textContent =
            loading
                ? config.signingIn
                : config.signIn;

        get("student-submit-icon").hidden =
            loading;

        get("student-login-spinner").hidden =
            !loading;

    };

    // ======================================
    // AJAX LOGIN
    // ======================================

    form.addEventListener("submit", async event => {

        event.preventDefault();

        if (busy || !form.reportValidity()) {
            return;
        }

        const formData = new FormData(form);

        feedback.hidden = true;

        setLoading(true);

        let redirecting = false;

        try {

            const response = await fetch(
                window.location.pathname
                + window.location.search,
                {
                    method: "POST",

                    credentials: "same-origin",

                    cache: "no-store",

                    headers: {
                        "Accept": "application/json"
                    },

                    body: formData
                }
            );

            let data;

            try {

                data = await response.json();

            } catch (error) {

                throw new Error(config.serverError);

            }

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || config.serverError
                );

            }

            const redirectUrl = new URL(
                data.redirect,
                window.location.origin
            );

            if (
                redirectUrl.origin
                !== window.location.origin
            ) {
                throw new Error(config.serverError);
            }

            showFeedback(
                data.message,
                "success"
            );

            password.value = "";

            redirecting = true;

            window.location.replace(
                redirectUrl.href
            );

        } catch (error) {

            showFeedback(
                error.message || config.serverError,
                "error"
            );

            password.value = "";

        } finally {

            if (!redirecting) {

                setLoading(false);

                password.focus();

            }

        }

    });

});
