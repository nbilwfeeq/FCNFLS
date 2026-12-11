
document.addEventListener("DOMContentLoaded", () => {

    "use strict";

    const get = id => document.getElementById(id);

    const configElement = get("settings-config-data");
    const form = get("system-settings-form");

    if (!configElement || !form) return;

    const config = JSON.parse(
        configElement.textContent
    );

    const translations = config.translations;

    const saveButton = get("settings-save-button");
    const discardButton = get("settings-discard-button");

    const saveLabel = get("settings-save-label");
    const saveStatus = get("settings-save-status");
    const statusText = get("settings-status-text");

    const lastUpdated = get("settings-last-updated");

    const feedback = get("settings-feedback");

    const feedbackMessage = get(
        "settings-feedback-message"
    );

    const feedbackClose = get(
        "settings-feedback-close"
    );

    const acronym = get("system_acronym");

    const editableKeys = [
        "system_name",
        "system_acronym",
        "default_language",
        "default_theme",
        "allow_registration",
        "maintenance_mode"
    ];

    let originalSettings = {
        ...config.settings
    };

    let saving = false;
    let dirty = false;
    let notificationTimer = null;

    // ==========================================
    // REFRESH LUCIDE ICONS
    // ==========================================

    const refreshIcons = () => {

        try {

            window.lucide?.createIcons();

        } catch (error) {

            console.warn(
                "Icon refresh failed:",
                error
            );
        }
    };

    // ==========================================
    // GET CURRENT FORM VALUES
    // ==========================================

    const readSettings = () => {

        const values = {};

        editableKeys.forEach(key => {

            const element = form.elements.namedItem(key);

            if (!element) return;

            if (element.type === "checkbox") {

                values[key] = element.checked
                    ? "1"
                    : "0";

            } else {

                values[key] = element.value.trim();
            }

        });

        return values;
    };

    // ==========================================
    // RESTORE FORM VALUES
    // ==========================================

    const applySettings = settings => {

        editableKeys.forEach(key => {

            const element = form.elements.namedItem(key);

            if (!element) return;

            if (element.type === "checkbox") {

                element.checked =
                    String(settings[key]) === "1";

            } else {

                element.value =
                    settings[key] ?? "";
            }

        });
    };

    // ==========================================
    // UNSAVED CHANGES DETECTION
    // ==========================================

    const updateDirtyState = () => {

        const current = readSettings();

        dirty = editableKeys.some(key => {

            return String(current[key] ?? "")
                !== String(originalSettings[key] ?? "");

        });

        saveButton.disabled =
            saving || !dirty || config.loadError;

        discardButton.disabled =
            saving || !dirty || config.loadError;

        saveStatus.dataset.dirty = String(dirty);

        statusText.textContent = dirty

            ? translations.unsaved

            : translations.allSaved;

    };

    // ==========================================
    // LOADING STATE
    // ==========================================

    const setSaving = value => {

        saving = value;

        editableKeys.forEach(key => {

            const element = form.elements.namedItem(key);

            if (element) {
                element.disabled = saving || config.loadError;
            }

        });

        form.setAttribute(
            "aria-busy",
            String(saving)
        );

        saveLabel.textContent = saving

            ? translations.saving

            : translations.save;

        const oldIcon = saveButton.querySelector(
            "svg, i"
        );

        if (oldIcon) {

            const icon = document.createElement("i");

            icon.setAttribute(
                "data-lucide",
                saving ? "loader-circle" : "save"
            );

            if (saving) {
                icon.classList.add(
                    "settings-saving-icon"
                );
            }

            oldIcon.replaceWith(icon);
        }

        refreshIcons();

        updateDirtyState();
    };

    // ==========================================
    // NOTIFICATION
    // ==========================================

    const hideFeedback = () => {

        clearTimeout(notificationTimer);

        feedback.hidden = true;

    };

    const showFeedback = (
        message,
        type = "success"
    ) => {

        clearTimeout(notificationTimer);

        feedback.dataset.type = type;

        feedbackMessage.textContent = message;

        feedback.setAttribute(
            "role",
            type === "error" ? "alert" : "status"
        );

        feedback.hidden = false;

        notificationTimer = setTimeout(
            hideFeedback,
            6000
        );

    };

    feedbackClose?.addEventListener(
        "click",
        hideFeedback
    );

    // ==========================================
    // FORM INPUT EVENTS
    // ==========================================

    acronym?.addEventListener("input", () => {

        acronym.value =
            acronym.value.toUpperCase();

    });

    form.addEventListener(
        "input",
        updateDirtyState
    );

    form.addEventListener(
        "change",
        updateDirtyState
    );

    // ==========================================
    // DISCARD CHANGES
    // ==========================================

    discardButton.addEventListener("click", () => {

        if (saving || !dirty) return;

        if (!window.confirm(
            translations.discardConfirm
        )) {
            return;
        }

        applySettings(originalSettings);

        hideFeedback();

        updateDirtyState();

    });

    // ==========================================
    // SAVE SETTINGS USING AJAX
    // ==========================================

    form.addEventListener("submit", async event => {

        event.preventDefault();

        if (
            saving ||
            !dirty ||
            config.loadError
        ) {
            return;
        }

        if (!form.reportValidity()) {
            return;
        }

        // Build FormData before disabling inputs.

        const formData = new FormData(form);

        const current = readSettings();

        // Include unchecked switch values.

        editableKeys.forEach(key => {

            formData.set(
                key,
                current[key]
            );

        });

        const url = new URL(
            form.getAttribute("action")
            || window.location.pathname,
            window.location.href
        );

        hideFeedback();

        setSaving(true);

        try {

            const response = await fetch(url.href, {

                method: "POST",

                credentials: "same-origin",

                cache: "no-store",

                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },

                body: formData

            }).catch(() => { throw new Error(translations.networkError || translations.saveFailed); });

            let data;

            try {

                data = await response.json();

            } catch (error) {

                throw new Error(
                    translations.saveFailed
                    + " (HTTP "
                    + response.status
                    + ")"
                );

            }

            if (
                !response.ok ||
                data.success !== true
            ) {

                throw new Error(
                    data.message
                    || translations.saveFailed
                );

            }

            if (
                !data.settings ||
                typeof data.settings !== "object"
            ) {

                throw new Error(
                    translations.saveFailed
                );

            }

            // Update the saved configuration snapshot.

            originalSettings = {
                ...data.settings
            };

            applySettings(originalSettings);

            lastUpdated.textContent =
                data.last_updated
                || translations.notAvailable;

            showFeedback(
                data.message || translations.saved
            );

        } catch (error) {

            console.error(
                "Settings save failed:",
                error
            );

            showFeedback(
                error.message
                || translations.saveFailed,
                "error"
            );

        } finally {

            setSaving(false);

        }

    });

    // ==========================================
    // SETTINGS SECTION NAVIGATION
    // ==========================================

    const navigation = Array.from(
        document.querySelectorAll(
            "[data-settings-nav]"
        )
    );

    const setActiveSection = id => {

        navigation.forEach(link => {

            const active =
                link.getAttribute("href") === `#${id}`;

            link.classList.toggle(
                "active",
                active
            );

            if (active) {

                link.setAttribute(
                    "aria-current",
                    "location"
                );

            } else {

                link.removeAttribute(
                    "aria-current"
                );

            }

        });

    };

    navigation.forEach(link => {

        link.addEventListener("click", event => {

            const id = link.getAttribute("href")
                .substring(1);

            const section = get(id);

            if (!section) return;

            event.preventDefault();

            const reduceMotion = window.matchMedia(
                "(prefers-reduced-motion: reduce)"
            ).matches;

            section.scrollIntoView({

                behavior: reduceMotion
                    ? "instant"
                    : "smooth",

                block: "start"

            });

            setActiveSection(id);

        });

    });

    // ==========================================
    // UPDATE ACTIVE SECTION ON SCROLL
    // ==========================================

    const sections = Array.from(
        document.querySelectorAll(
            ".settings-section"
        )
    );

    let scrollScheduled = false;

    const updateActiveSection = () => {

        let active = sections[0];

        sections.forEach(section => {

            if (
                section.getBoundingClientRect().top
                <= 160
            ) {
                active = section;
            }

        });

        if (active) {
            setActiveSection(active.id);
        }

    };

    window.addEventListener("scroll", () => {

        if (scrollScheduled) return;

        scrollScheduled = true;

        requestAnimationFrame(() => {

            updateActiveSection();

            scrollScheduled = false;

        });

    }, {
        passive: true
    });

    // ==========================================
    // WARN BEFORE LEAVING UNSAVED SETTINGS
    // ==========================================

    window.addEventListener(
        "beforeunload",
        event => {

            if (!dirty && !saving) return;

            event.preventDefault();

            event.returnValue = "";

        }
    );

    // ==========================================
    // INITIALIZATION
    // ==========================================

    if (config.loadError) {

        editableKeys.forEach(key => {

            const element =
                form.elements.namedItem(key);

            if (element) {
                element.disabled = true;
            }

        });

    }

    updateDirtyState();

    updateActiveSection();

    refreshIcons();

});
