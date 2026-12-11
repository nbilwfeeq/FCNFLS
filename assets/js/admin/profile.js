
document.addEventListener("DOMContentLoaded", () => {

    "use strict";

    const get = id => document.getElementById(id);

    const configElement = get("profile-config-data");
    const page = get("profile-page");

    if (!configElement || !page) return;

    const config = JSON.parse(
        configElement.textContent
    );

    const translations = config.translations;

    let profile = { ...config.profile };

    let busy = false;
    let previewUrl = null;
    let notificationTimer = null;

    const informationForm = get(
        "profile-information-form"
    );

    const pictureForm = get(
        "profile-picture-form"
    );

    const passwordForm = get(
        "profile-password-form"
    );

    const fullname = get("profile-fullname");
    const username = get("profile-username");
    const email = get("profile-email");

    const saveInformation = get(
        "profile-save-information"
    );

    const discardInformation = get(
        "profile-discard"
    );

    const pictureInput = get(
        "profile-picture-input"
    );

    const picturePreview = get(
        "profile-picture-preview"
    );

    const choosePicture = get(
        "profile-choose-picture"
    );

    const uploadPicture = get(
        "profile-upload-picture"
    );

    const cancelPicture = get(
        "profile-cancel-picture"
    );

    const removePicture = get(
        "profile-remove-picture"
    );

    const filename = get(
        "profile-picture-filename"
    );

    const feedback = get("profile-feedback");

    const feedbackMessage = get(
        "profile-feedback-message"
    );

    // ==========================================
    // ICONS
    // ==========================================

    const refreshIcons = () => {

        window.lucide?.createIcons();

    };

    // ==========================================
    // NOTIFICATIONS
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

        feedback.setAttribute(
            "role",
            type === "error" ? "alert" : "status"
        );

        feedbackMessage.textContent = message;

        feedback.hidden = false;

        notificationTimer = setTimeout(
            hideFeedback,
            6000
        );

    };

    get("profile-feedback-close")
        ?.addEventListener(
            "click",
            hideFeedback
        );

    // ==========================================
    // UNSAVED INFORMATION
    // ==========================================

    const readInformation = () => ({

        fullname: fullname.value.trim(),

        username: username.value.trim(),

        email: email.value.trim().toLowerCase()

    });

    const informationIsDirty = () => {

        const current = readInformation();

        return Object.keys(current).some(key => {

            return current[key] !== profile[key];

        });

    };

    const updateInformationButtons = () => {

        const dirty = informationIsDirty();

        saveInformation.disabled =
            busy || !dirty;

        discardInformation.disabled =
            busy || !dirty;

    };

    const restoreInformation = () => {

        fullname.value = profile.fullname;

        username.value = profile.username;

        email.value = profile.email;

        updateInformationButtons();

    };

    informationForm.addEventListener(
        "input",
        updateInformationButtons
    );

    discardInformation.addEventListener(
        "click",
        () => {

            if (busy) return;

            if (!window.confirm(
                translations.discardConfirm
            )) {
                return;
            }

            restoreInformation();

        }
    );

    // ==========================================
    // RENDER PROFILE AVATAR
    // ==========================================

    const renderAvatar = (
        element,
        imageUrl,
        initials
    ) => {

        if (!element) return;

        element.replaceChildren();

        if (!imageUrl) {

            element.textContent = initials;

            return;
        }

        const image = document.createElement("img");

        image.alt = "";

        image.addEventListener(
            "error",
            () => {

                if (image.parentNode === element) {
                    element.textContent = initials;
                }

            },
            { once: true }
        );

        image.src = imageUrl;

        element.appendChild(image);

    };

    // ==========================================
    // UPDATE PROFILE UI
    // ==========================================

    const renderProfile = () => {

        get("profile-display-name")
            .textContent = profile.fullname;

        get("profile-display-username")
            .textContent = `@${profile.username}`;

        get("profile-display-email")
            .textContent = profile.email;

        get("profile-last-updated")
            .textContent = profile.updated_at;

        const headerName = get(
            "admin-header-name"
        );

        if (headerName) {

            headerName.textContent =
                profile.fullname;

            headerName.title =
                profile.fullname;

        }

        document.querySelectorAll(
            "[data-profile-avatar]"
        ).forEach(element => {

            // Preserve a selected image preview until
            // the user uploads or cancels it.

            if (
                element === picturePreview
                && previewUrl
            ) {
                return;
            }

            renderAvatar(
                element,
                profile.image_url,
                profile.initials
            );

        });

        renderAvatar(
            get("admin-header-avatar"),
            profile.image_url,
            profile.initials
        );

        removePicture.hidden =
            !profile.image_url || Boolean(previewUrl);

        updateInformationButtons();

    };

    // ==========================================
    // LOADING STATE
    // ==========================================

    const setBusy = (value, form = null) => {

        busy = value;

        page.setAttribute(
            "aria-busy",
            String(value)
        );

        page.querySelectorAll(
            "input, button, select, textarea"
        ).forEach(element => {

            element.disabled = value;

        });

        if (form) {

            form.classList.toggle(
                "profile-loading",
                value
            );

        }

        updateInformationButtons();

    };

    // ==========================================
    // AJAX REQUEST
    // ==========================================

    const sendRequest = async (
        formData,
        form,
        onSuccess
    ) => {

        if (busy) return;

        hideFeedback();

        setBusy(true, form);

        try {

            const url = new URL(
                window.location.href
            );

            url.hash = "";

            const response = await fetch(
                url.href,
                {
                    method: "POST",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    body: formData
                }
            ).catch(() => { throw new Error(translations.networkError || translations.saveFailed); });

            let data;

            try {

                data = await response.json();

            } catch {

                throw new Error(
                    translations.saveFailed
                    + ` (HTTP ${response.status})`
                );

            }

            if (
                !response.ok
                || data.success !== true
                || !data.profile
            ) {

                throw new Error(
                    data.message
                    || translations.saveFailed
                );

            }

            profile = { ...data.profile };

            onSuccess?.();

            renderProfile();

            showFeedback(data.message);

        } catch (error) {

            console.error(
                "Profile operation failed:",
                error
            );

            showFeedback(
                error.message
                || translations.saveFailed,
                "error"
            );

        } finally {

            setBusy(false, form);

        }

    };

    // ==========================================
    // UPDATE PERSONAL INFORMATION
    // ==========================================

    informationForm.addEventListener(
        "submit",
        event => {

            event.preventDefault();

            if (
                busy
                || !informationIsDirty()
                || !informationForm.reportValidity()
            ) {
                return;
            }

            const formData = new FormData(
                informationForm
            );

            const current = readInformation();

            Object.entries(current).forEach(
                ([key, value]) => {

                    formData.set(key, value);

                }
            );

            sendRequest(
                formData,
                informationForm,
                restoreInformation
            );

        }
    );

    // ==========================================
    // RESET PICTURE PREVIEW
    // ==========================================

    const resetPicture = () => {

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;

        }

        pictureInput.value = "";

        filename.textContent = "";
        filename.hidden = true;

        uploadPicture.hidden = true;

        cancelPicture.hidden = true;

        removePicture.hidden =
            !profile.image_url;

        renderAvatar(
            picturePreview,
            profile.image_url,
            profile.initials
        );

    };

    // ==========================================
    // SELECT PROFILE PICTURE
    // ==========================================

    choosePicture.addEventListener(
        "click",
        () => {

            if (!busy) {
                pictureInput.click();
            }

        }
    );

    pictureInput.addEventListener(
        "change",
        () => {

            const file = pictureInput.files[0];

            if (!file) {

                resetPicture();

                return;
            }

            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!allowedTypes.includes(file.type)) {

                resetPicture();

                showFeedback(
                    translations.invalidImage,
                    "error"
                );

                return;
            }

            if (file.size > 2 * 1024 * 1024) {

                resetPicture();

                showFeedback(
                    translations.imageTooLarge,
                    "error"
                );

                return;
            }

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }

            previewUrl = URL.createObjectURL(file);

            renderAvatar(
                picturePreview,
                previewUrl,
                profile.initials
            );

            filename.textContent = file.name;

            filename.hidden = false;

            uploadPicture.hidden = false;

            cancelPicture.hidden = false;

            removePicture.hidden = true;

        }
    );

    cancelPicture.addEventListener(
        "click",
        resetPicture
    );

    // ==========================================
    // UPLOAD PICTURE
    // ==========================================

    pictureForm.addEventListener(
        "submit",
        event => {

            event.preventDefault();

            if (
                busy
                || !pictureInput.files.length
            ) {
                return;
            }

            const formData = new FormData(
                pictureForm
            );

            sendRequest(
                formData,
                pictureForm,
                resetPicture
            );

        }
    );

    // ==========================================
    // REMOVE PICTURE
    // ==========================================

    removePicture.addEventListener(
        "click",
        () => {

            if (busy) return;

            if (!window.confirm(
                translations.removeConfirm
            )) {
                return;
            }

            const formData = new FormData();

            formData.set(
                "csrf_token",
                config.csrfToken
            );

            formData.set(
                "operation",
                "remove_picture"
            );

            sendRequest(
                formData,
                pictureForm,
                resetPicture
            );

        }
    );

    // ==========================================
    // PASSWORD VISIBILITY
    // ==========================================

    const setPasswordVisibility = (
        button,
        visible
    ) => {

        const input = get(
            button.dataset.passwordToggle
        );

        if (!input) return;

        input.type = visible
            ? "text"
            : "password";

        button.setAttribute(
            "aria-label",
            visible
                ? translations.hidePassword
                : translations.showPassword
        );

        button.setAttribute(
            "aria-pressed",
            String(visible)
        );

        const icon = document.createElement("i");

        icon.setAttribute(
            "data-lucide",
            visible ? "eye-off" : "eye"
        );

        button.replaceChildren(icon);

        refreshIcons();

    };

    const passwordToggles =
        document.querySelectorAll(
            "[data-password-toggle]"
        );

    passwordToggles.forEach(button => {

        button.addEventListener(
            "click",
            () => {

                const input = get(
                    button.dataset.passwordToggle
                );

                setPasswordVisibility(
                    button,
                    input.type === "password"
                );

            }
        );

    });

    // ==========================================
    // CHANGE PASSWORD
    // ==========================================

    passwordForm.addEventListener(
        "submit",
        event => {

            event.preventDefault();

            if (
                busy
                || !passwordForm.reportValidity()
            ) {
                return;
            }

            const password = get(
                "new_password"
            ).value;

            const confirmation = get(
                "confirm_password"
            ).value;

            const passwordBytes =
                new TextEncoder().encode(password).length;

            if (
                passwordBytes < 12
                || passwordBytes > 72
                || password.includes("\0")
            ) {

                showFeedback(
                    translations.invalidPassword,
                    "error"
                );

                return;
            }

            if (password !== confirmation) {

                showFeedback(
                    translations.passwordMismatch,
                    "error"
                );

                return;
            }

            const formData = new FormData(
                passwordForm
            );

            sendRequest(
                formData,
                passwordForm,
                () => {

                    passwordForm.reset();

                    passwordToggles.forEach(button => {

                        setPasswordVisibility(
                            button,
                            false
                        );

                    });

                }
            );

        }
    );

    // ==========================================
    // UNSAVED CHANGES WARNING
    // ==========================================

    window.addEventListener(
        "beforeunload",
        event => {

            const passwordDirty = [
                "current_password",
                "new_password",
                "confirm_password"
            ].some(id => get(id).value !== "");

            if (
                !busy
                && !informationIsDirty()
                && !previewUrl
                && !passwordDirty
            ) {
                return;
            }

            event.preventDefault();

            event.returnValue = "";

        }
    );

    // ==========================================
    // INITIALIZATION
    // ==========================================

    updateInformationButtons();

    refreshIcons();

});
