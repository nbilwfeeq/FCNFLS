
document.addEventListener("DOMContentLoaded", () => {

    const get = id => document.getElementById(id);

    const refreshIcons = () => {
        window.lucide?.createIcons();
    };

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    );

    const finePointer = window.matchMedia(
        "(hover: hover) and (pointer: fine)"
    );

    const replaceIcon = (element, name) => {

        if (!element) return;

        const icon = document.createElement("i");

        icon.setAttribute("data-lucide", name);

        element.replaceChildren(icon);

        refreshIcons();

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

    // ======================================
    // CAMPUS GATEWAY ELEMENTS
    // ======================================

    const hero = get("gateway-hero");

    const map = get("gateway-map");

    const mapStage = get("gateway-map-stage");

    const routeGroup = get("gateway-route-group");

    const floorSelector = get("gateway-floor-selector");

    const locationText = get("gateway-location-text");

    const motionToggle = get("gateway-motion-toggle");

    const floorButtons = document.querySelectorAll(
        ".gateway-floor-button"
    );

    const mapFloors = document.querySelectorAll(
        "[data-map-floor]"
    );

    let currentLevel = 4;

    let motionPaused = reducedMotion.matches;

    // ======================================
    // ANIMATION PREFERENCE
    // ======================================

    try {

        if (
            localStorage.getItem("fcnfls-gateway-motion")
            === "paused"
        ) {
            motionPaused = true;
        }

    } catch (error) { }

    const updateMotion = () => {

        hero?.classList.toggle(
            "motion-paused",
            motionPaused
        );

        if (motionToggle) {

            motionToggle.setAttribute(
                "aria-pressed",
                String(motionPaused)
            );

            motionToggle.setAttribute(
                "aria-label",
                motionPaused
                    ? motionToggle.dataset.playLabel
                    : motionToggle.dataset.pauseLabel
            );

            motionToggle.disabled = reducedMotion.matches;

            replaceIcon(
                motionToggle,
                motionPaused ? "play" : "pause"
            );

        }

        if (motionPaused && map) {

            map.style.transform = "none";

        }

    };

    updateMotion();

    motionToggle?.addEventListener("click", () => {

        if (reducedMotion.matches) return;

        motionPaused = !motionPaused;

        try {

            localStorage.setItem(
                "fcnfls-gateway-motion",
                motionPaused ? "paused" : "playing"
            );

        } catch (error) { }

        updateMotion();

    });

    reducedMotion.addEventListener("change", event => {

        if (event.matches) {

            motionPaused = true;

        }

        updateMotion();

    });

    // ======================================
    // INTERACTIVE FLOOR SELECTOR
    // ======================================

    const selectFloor = level => {

        if (
            !Number.isInteger(level)
            || level < 1
            || level > 4
        ) {
            return;
        }

        currentLevel = level;

        floorButtons.forEach(button => {

            const active =
                Number(button.dataset.level) === level;

            button.classList.toggle(
                "is-active",
                active
            );

            button.setAttribute(
                "aria-pressed",
                String(active)
            );

        });

        mapFloors.forEach(floor => {

            const floorNumber = Number(
                floor.dataset.mapFloor
            );

            floor.classList.toggle(
                "is-active",
                floorNumber === level
            );

        });

        // Move selected floor above the others
        // so its rooms and route remain visible.

        const selectedFloor = Array.from(mapFloors)
            .find(floor =>
                Number(floor.dataset.mapFloor) === level
            );

        if (selectedFloor && routeGroup) {

            routeGroup.parentNode.insertBefore(
                selectedFloor,
                routeGroup
            );

        }

        // Match the route position to the selected floor.

        const offset = 150 - ((level - 1) * 46);

        if (routeGroup) {

            routeGroup.setAttribute(
                "transform",
                `translate(0, ${offset})`
            );

            if (
                !motionPaused
                && !reducedMotion.matches
            ) {

                routeGroup.animate(
                    [
                        { opacity: 0.25 },
                        { opacity: 1 }
                    ],
                    {
                        duration: 350,
                        easing: "ease-out"
                    }
                );

            }

        }

        if (locationText) {

            const label =
                floorSelector?.dataset.levelLabel
                || "Level";

            locationText.textContent =
                `${label} ${currentLevel}`;

        }

    };

    floorButtons.forEach(button => {

        button.addEventListener("click", () => {

            selectFloor(
                Number(button.dataset.level)
            );

        });

    });

    selectFloor(currentLevel);

    // ======================================
    // MOUSE PARALLAX
    // ======================================

    let animationFrame = null;

    mapStage?.addEventListener("pointermove", event => {

        if (
            !map
            || motionPaused
            || reducedMotion.matches
            || !finePointer.matches
        ) {
            return;
        }

        const rect = mapStage.getBoundingClientRect();

        const x = (
            event.clientX - rect.left
        ) / rect.width - 0.5;

        const y = (
            event.clientY - rect.top
        ) / rect.height - 0.5;

        if (animationFrame !== null) {

            cancelAnimationFrame(animationFrame);

        }

        animationFrame = requestAnimationFrame(() => {

            const rotateY = x * 16;

            const rotateX = y * -12;

            map.style.transform = `
                perspective(1000px)
                rotateX(${rotateX}deg)
                rotateY(${rotateY}deg)
                translate3d(${x * 8}px, ${y * 8}px, 0)
            `;

            animationFrame = null;

        });

    });

    mapStage?.addEventListener("pointerleave", () => {

        if (animationFrame !== null) {

            cancelAnimationFrame(animationFrame);

            animationFrame = null;

        }

        if (map) {

            map.style.transform = "none";

        }

    });

    // ======================================
    // LOGIN ELEMENTS
    // ======================================

    const form = get("student-login-form");

    const configElement = get("student-login-config");

    if (!form || !configElement) return;

    let config;

    try {

        config = JSON.parse(
            configElement.textContent
        );

    } catch (error) {

        console.error(
            "FCNFLS login configuration is invalid."
        );

        return;

    }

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

    const submitText = get(
        "student-submit-text"
    );

    const submitIcon = get(
        "student-submit-icon"
    );

    const spinner = get(
        "student-login-spinner"
    );

    const formIcon = get(
        "gateway-form-icon"
    );

    const formWrapper = form.closest(
        ".student-form-wrapper"
    );

    if (
        !username
        || !password
        || !passwordToggle
        || !feedback
        || !submit
        || !submitText
        || !submitIcon
        || !spinner
    ) {
        return;
    }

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

        replaceIcon(
            passwordToggle,
            visible ? "eye-off" : "eye"
        );

    });

    const resetPasswordVisibility = () => {

        password.type = "password";

        passwordToggle.setAttribute(
            "aria-pressed",
            "false"
        );

        passwordToggle.setAttribute(
            "aria-label",
            config.showPassword
        );

        replaceIcon(
            passwordToggle,
            "eye"
        );

    };

    // ======================================
    // FEEDBACK MESSAGE
    // ======================================

    const showFeedback = (message, type) => {

        feedback.setAttribute(
            "role",
            type === "error"
                ? "alert"
                : "status"
        );

        feedback.textContent = message;

        feedback.dataset.type = type;

        feedback.hidden = false;

    };

    // ======================================
    // HERO STATE
    // ======================================

    const setHeroState = state => {

        if (hero) {

            hero.dataset.state = state;

        }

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

        submitText.textContent = loading
            ? config.signingIn
            : config.signIn;

        submitIcon.toggleAttribute(
            "hidden",
            loading
        );

        spinner.hidden = !loading;

        setHeroState(
            loading ? "loading" : "idle"
        );

    };

    // ======================================
    // ERROR ANIMATION
    // ======================================

    const animateError = () => {

        if (
            !formWrapper
            || reducedMotion.matches
        ) {
            return;
        }

        formWrapper.classList.remove(
            "is-error"
        );

        // Restart the CSS animation.

        void formWrapper.offsetWidth;

        formWrapper.classList.add(
            "is-error"
        );

    };

    formWrapper?.addEventListener(
        "animationend",
        event => {

            if (
                event.animationName
                === "gateway-shake"
            ) {

                formWrapper.classList.remove(
                    "is-error"
                );

            }

        }
    );

    // ======================================
    // SUCCESS ANIMATION
    // ======================================

    const animateSuccess = () => {

        setHeroState("success");

        spinner.hidden = true;

        submitIcon.setAttribute(
            "hidden",
            ""
        );

        submit.classList.add(
            "is-success"
        );

        submitText.textContent =
            document.documentElement.lang === "ms"
                ? "Berjaya log masuk"
                : "Signed in successfully";

        if (formIcon) {

            formIcon.classList.add(
                "is-success"
            );

            replaceIcon(
                formIcon,
                "check"
            );

        }

        form.setAttribute(
            "aria-busy",
            "false"
        );

    };

    const wait = milliseconds =>
        new Promise(resolve =>
            setTimeout(resolve, milliseconds)
        );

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

                throw new Error(
                    config.serverError
                );

            }

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || config.serverError
                );

            }

            if (
                typeof data.redirect !== "string"
                || data.redirect === ""
            ) {

                throw new Error(
                    config.serverError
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

                throw new Error(
                    config.serverError
                );

            }

            // Authentication succeeded.

            showFeedback(
                data.message,
                "success"
            );

            password.value = "";

            resetPasswordVisibility();

            animateSuccess();

            // Allow the success animation to finish.

            if (!reducedMotion.matches) {

                await wait(650);

            }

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

            resetPasswordVisibility();

            animateError();

        } finally {

            if (!redirecting) {

                setLoading(false);

                password.focus();

            }

        }

    });

});
