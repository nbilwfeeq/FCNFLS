
document.addEventListener("DOMContentLoaded", () => {

    const get = id => document.getElementById(id);

    const refreshIcons = () => {
        window.lucide?.createIcons();
    };

    refreshIcons();

    // ==========================================
    // THEME TOGGLE
    // ==========================================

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

    const form = get("student-register-form");

    const configElement = get(
        "student-register-config"
    );

    if (!form || !configElement) return;

    const config = JSON.parse(
        configElement.textContent
    );

    const fullname = get("fullname");
    const matrix = get("matrix_no");
    const email = get("student_email");
    const course = get("course");
    const username = get("username");
    const password = get("password");
    const confirmPassword = get("confirm_password");

    const feedback = get("register-feedback");

    const submit = get("register-submit");

    const strength = get("password-strength");

    const strengthLabel = get(
        "password-strength-label"
    );

    const strengthBars = strength.querySelectorAll(
        ".register-strength-bars span"
    );

    const matchHint = get("password-match");

    let busy = false;

    // ==========================================
    // INPUT VALIDATION STATE
    // ==========================================

    const setFieldState = (field, valid = null) => {

        delete field.dataset.invalid;
        delete field.dataset.valid;

        field.removeAttribute("aria-invalid");

        if (valid === true) {

            field.dataset.valid = "true";

        } else if (valid === false) {

            field.dataset.invalid = "true";

            field.setAttribute(
                "aria-invalid",
                "true"
            );
        }
    };

    // ==========================================
    // AUTOMATIC MATRIC NUMBER AND EMAIL
    // ==========================================

    const updateEmail = () => {

        matrix.value = matrix.value
            .toUpperCase()
            .replace(/\s/g, "");

        const valid = /^B[0-9]{9}$/.test(
            matrix.value
        );

        email.value = valid
            ? matrix.value.toLowerCase()
            + "@student.utem.edu.my"
            : "";

        matrix.setCustomValidity(
            matrix.value && !valid
                ? config.invalidMatrix
                : ""
        );

        setFieldState(
            matrix,
            matrix.value
                ? valid
                : null
        );

        return valid;
    };

    matrix.addEventListener(
        "input",
        updateEmail
    );

    // ==========================================
    // USERNAME VALIDATION
    // ==========================================

    const validateUsername = () => {

        const valid =
            /^[a-zA-Z0-9._-]{3,100}$/.test(
                username.value
            );

        username.setCustomValidity(
            username.value && !valid
                ? config.invalidUsername
                : ""
        );

        setFieldState(
            username,
            username.value ? valid : null
        );

        return valid;
    };

    username.addEventListener(
        "input",
        validateUsername
    );

    // ==========================================
    // PASSWORD VISIBILITY
    // ==========================================

    document.querySelectorAll(
        "[data-password-toggle]"
    ).forEach(button => {

        button.addEventListener("click", () => {

            const field = get(
                button.dataset.passwordToggle
            );

            if (!field) return;

            const visible =
                field.type === "password";

            field.type = visible
                ? "text"
                : "password";

            button.setAttribute(
                "aria-pressed",
                String(visible)
            );

            button.setAttribute(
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

            button.replaceChildren(icon);

            refreshIcons();

        });

    });

    // ==========================================
    // PASSWORD LENGTH VALIDATION
    // ==========================================

    const passwordByteLength = value =>
        new TextEncoder().encode(value).length;

    const validatePassword = () => {

        const length = passwordByteLength(
            password.value
        );

        const valid =
            length >= 12
            && length <= 72
            && !password.value.includes("\0");

        password.setCustomValidity(
            password.value && !valid
                ? config.invalidPassword
                : ""
        );

        return valid;
    };

    // ==========================================
    // PASSWORD STRENGTH
    // ==========================================

    const updateStrength = () => {

        const value = password.value;

        if (!value) {

            strength.hidden = true;

            return;
        }

        strength.hidden = false;

        let score = 1;

        if (value.length >= 12) score++;

        if (value.length >= 16) score++;

        const variety = [
            /[a-z]/.test(value),
            /[A-Z]/.test(value),
            /[0-9]/.test(value),
            /[^a-zA-Z0-9]/.test(value)
        ].filter(Boolean).length;

        if (variety >= 3) score++;

        if (
            /^(.)\1+$/.test(value)
            || /password|123456|qwerty/i.test(value)
            || !validatePassword()
        ) {
            score = 1;
        }

        score = Math.min(score, 4);

        const labels = [
            config.weak,
            config.fair,
            config.good,
            config.strong
        ];

        strength.dataset.level = String(score);

        strengthLabel.textContent =
            labels[score - 1];

        strengthBars.forEach((bar, index) => {

            bar.classList.toggle(
                "active",
                index < score
            );

        });
    };

    // ==========================================
    // CONFIRM PASSWORD
    // ==========================================

    const updatePasswordMatch = () => {

        if (!confirmPassword.value) {

            matchHint.hidden = true;

            confirmPassword.setCustomValidity("");

            setFieldState(confirmPassword);

            return false;
        }

        const matched =
            password.value === confirmPassword.value;

        matchHint.hidden = false;

        matchHint.textContent = matched
            ? config.passwordMatch
            : config.passwordMismatch;

        matchHint.dataset.state = matched
            ? "success"
            : "error";

        confirmPassword.setCustomValidity(
            matched
                ? ""
                : config.passwordMismatch
        );

        setFieldState(
            confirmPassword,
            matched
        );

        return matched;
    };

    password.addEventListener("input", () => {

        validatePassword();

        updateStrength();

        updatePasswordMatch();

    });

    confirmPassword.addEventListener(
        "input",
        updatePasswordMatch
    );

    // ==========================================
    // FEEDBACK
    // ==========================================

    const showFeedback = (
        message,
        type,
        errors = []
    ) => {

        feedback.replaceChildren();

        feedback.dataset.type = type;

        feedback.setAttribute(
            "role",
            type === "error"
                ? "alert"
                : "status"
        );

        const messageElement =
            document.createElement("div");

        messageElement.textContent = message;

        feedback.appendChild(messageElement);

        const remainingErrors = [
            ...new Set(errors)
        ].filter(error => error !== message);

        if (remainingErrors.length) {

            const list = document.createElement("ul");

            list.className = "register-error-list";

            remainingErrors.forEach(error => {

                const item =
                    document.createElement("li");

                item.textContent = error;

                list.appendChild(item);

            });

            feedback.appendChild(list);
        }

        feedback.hidden = false;

        feedback.focus({
            preventScroll: true
        });

        feedback.scrollIntoView({
            behavior: "auto",
            block: "center"
        });
    };

    // ==========================================
    // BACKEND FIELD ERRORS
    // ==========================================

    const applyServerErrors = codes => {

        const fieldMap = {
            invalid_fullname: fullname,
            invalid_matrix: matrix,
            invalid_email: matrix,
            duplicate_matrix: matrix,
            duplicate_email: matrix,
            invalid_course: course,
            invalid_username: username,
            duplicate_username: username,
            invalid_password: password,
            password_mismatch: confirmPassword
        };

        codes.forEach(code => {

            const field = fieldMap[code];

            if (field) {
                setFieldState(field, false);
            }

        });
    };

    [fullname, course].forEach(field => {

        field.addEventListener("input", () => {
            setFieldState(field);
        });

    });

    // ==========================================
    // LOADING STATE
    // ==========================================

    const setLoading = loading => {

        busy = loading;

        submit.disabled = loading;

        [
            fullname,
            matrix,
            username,
            password,
            confirmPassword
        ].forEach(field => {

            field.readOnly = loading;

        });

        course.disabled = loading;

        document.querySelectorAll(
            "[data-password-toggle]"
        ).forEach(button => {

            button.disabled = loading;

        });

        form.setAttribute(
            "aria-busy",
            String(loading)
        );

        get("register-submit-text").textContent =
            loading
                ? config.creatingAccount
                : config.createAccount;

        get("register-submit-icon").hidden =
            loading;

        get("register-spinner").hidden =
            !loading;
    };

    // ==========================================
    // AJAX REGISTRATION
    // ==========================================

    form.addEventListener("submit", async event => {

        event.preventDefault();

        if (busy) return;

        fullname.value = fullname.value.trim();

        username.value = username.value.trim();

        updateEmail();

        validateUsername();

        validatePassword();

        updatePasswordMatch();

        if (!form.reportValidity()) return;

        feedback.hidden = true;

        const formData = new FormData(form);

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

                showFeedback(
                    data.message || config.serverError,
                    "error",
                    Array.isArray(data.errors)
                        ? data.errors
                        : []
                );

                applyServerErrors(
                    Array.isArray(data.codes)
                        ? data.codes
                        : []
                );

                return;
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

            confirmPassword.value = "";

            redirecting = true;

            window.location.replace(
                redirectUrl.href
            );

        } catch (error) {

            showFeedback(
                config.serverError,
                "error"
            );

        } finally {

            if (!redirecting) {

                setLoading(false);

            }
        }

    });

    // ==========================================
    // INITIAL STATE
    // ==========================================

    updateEmail();

    validateUsername();

    validatePassword();

    updateStrength();

    updatePasswordMatch();

});
