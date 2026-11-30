
/**
 * FCNFLS - Student Profile
 *
 * Features:
 * - AJAX profile management
 * - Live profile updates
 * - Profile picture preview
 * - Drag and drop upload
 * - Password visibility
 * - Password strength indicator
 * - CSRF token synchronisation
 * - Theme synchronisation
 * - Active section navigation
 * - Interactive cover
 * - Toast notifications
 * - Unsaved changes protection
 */

(() => {

    "use strict";

    document.addEventListener("DOMContentLoaded", () => {

        // ==========================================
        // 1. CONFIGURATION
        // ==========================================

        const get = id => document.getElementById(id);

        const configElement = get("sp-config");

        if (!configElement) return;

        let config;

        try {

            config = JSON.parse(
                configElement.textContent
            );

        } catch (error) {

            console.error(
                "FCNFLS: Invalid profile configuration.",
                error
            );

            return;
        }

        const root = document.documentElement;

        const profilePage = get("student-profile");

        if (!profilePage) return;

        const THEME_KEY = "fcnfls-theme";

        const MAX_IMAGE_SIZE = 2 * 1024 * 1024;

        const ALLOWED_IMAGE_TYPES = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        const reducedMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)"
        ).matches;

        const isMalay = root.lang === "ms";

        let profile = { ...config.profile };

        let requestPending = false;

        let selectedPicture = null;

        let previewUrl = null;

        let toastTimer = null;

        let passwordLockUntil = 0;

        let passwordLockTimer = null;

        // ==========================================
        // 2. DOM ELEMENTS
        // ==========================================

        const informationForm =
            get("sp-information-form");

        const fullnameInput =
            get("sp-fullname");

        const usernameInput =
            get("sp-username");

        const saveInformationButton =
            get("sp-save-information");

        const discardInformationButton =
            get("sp-discard-information");

        const pictureForm =
            get("sp-picture-form");

        const pictureInput =
            get("sp-picture-input");

        const picturePreview =
            get("sp-picture-preview");

        const pictureFilename =
            get("sp-picture-filename");

        const choosePictureButton =
            get("sp-choose-picture");

        const uploadPictureButton =
            get("sp-upload-picture");

        const cancelPictureButton =
            get("sp-cancel-picture");

        const removePictureForm =
            get("sp-remove-picture-form");

        const pictureEditor =
            document.querySelector(".sp-picture-editor");

        const passwordForm =
            get("sp-password-form");

        const currentPassword =
            get("sp-current-password");

        const newPassword =
            get("sp-new-password");

        const confirmPassword =
            get("sp-confirm-password");

        const changePasswordButton =
            get("sp-change-password");

        const passwordMeter =
            get("sp-password-meter");

        const toast =
            get("sp-toast");

        const toastIcon =
            get("sp-toast-icon");

        const toastMessage =
            get("sp-toast-message");

        const toastClose =
            get("sp-toast-close");

        const defaultPictureDescription =
            pictureFilename?.textContent.trim() || "";

        // ==========================================
        // 3. LUCIDE ICONS
        // ==========================================

        function refreshIcons() {

            if (typeof lucide !== "undefined") {

                lucide.createIcons();
            }
        }

        function replaceIcon(container, iconName) {

            if (!container) return;

            const icon = document.createElement("i");

            icon.setAttribute(
                "data-lucide",
                iconName
            );

            container.replaceChildren(icon);

            refreshIcons();
        }

        // ==========================================
        // 4. TOAST NOTIFICATIONS
        // ==========================================

        function hideToast() {

            if (!toast) return;

            clearTimeout(toastTimer);

            toast.classList.remove("is-visible");

            toast.hidden = true;
        }

        function showToast(message, type = "success") {

            if (!toast || !toastMessage) return;

            clearTimeout(toastTimer);

            toastMessage.textContent = message;

            toast.dataset.type = type;

            toast.classList.remove(
                "is-success",
                "is-error",
                "is-warning"
            );

            toast.classList.add(`is-${type}`);

            toast.setAttribute(
                "role",
                type === "error" ? "alert" : "status"
            );

            toast.setAttribute(
                "aria-live",
                type === "error"
                    ? "assertive"
                    : "polite"
            );

            const icons = {

                success: "check-circle-2",

                error: "circle-alert",

                warning: "triangle-alert"
            };

            replaceIcon(
                toastIcon,
                icons[type] || icons.success
            );

            toast.hidden = false;

            requestAnimationFrame(() => {

                toast.classList.add("is-visible");
            });

            toastTimer = setTimeout(

                hideToast,

                type === "error" ? 6500 : 4000
            );
        }

        toastClose?.addEventListener(
            "click",
            hideToast
        );

        // ==========================================
        // 5. CSRF TOKEN SYNCHRONISATION
        // ==========================================

        function updateCsrfToken(token) {

            if (
                typeof token !== "string" ||
                !token
            ) return;

            document.querySelectorAll(
                'input[name="csrf_token"]'
            ).forEach(input => {

                input.value = token;

                input.defaultValue = token;
            });

            profile.csrf_token = token;
        }

        // ==========================================
        // 6. UNSAVED CHANGES
        // ==========================================

        function informationIsDirty() {

            return (

                fullnameInput.value !==
                profile.fullname ||

                usernameInput.value !==
                profile.username
            );
        }

        function passwordIsDirty() {

            return Boolean(

                currentPassword.value ||

                newPassword.value ||

                confirmPassword.value
            );
        }

        function hasUnsavedChanges() {

            return (

                informationIsDirty() ||

                selectedPicture !== null ||

                passwordIsDirty() ||

                requestPending
            );
        }

        window.addEventListener(
            "beforeunload",
            event => {

                if (!hasUnsavedChanges()) return;

                event.preventDefault();

                event.returnValue = "";
            }
        );

        // ==========================================
        // 7. BUTTON STATES
        // ==========================================

        function updateControlStates() {

            const dirty = informationIsDirty();

            const hasSelectedPicture =
                selectedPicture !== null;

            const passwordLocked =
                Date.now() < passwordLockUntil;

            saveInformationButton.disabled =
                requestPending || !dirty;

            discardInformationButton.disabled =
                requestPending || !dirty;

            choosePictureButton.disabled =
                requestPending;

            uploadPictureButton.disabled =
                requestPending || !hasSelectedPicture;

            cancelPictureButton.hidden =
                !hasSelectedPicture;

            cancelPictureButton.disabled =
                requestPending;

            changePasswordButton.disabled =
                requestPending || passwordLocked;

            const removeButton =
                removePictureForm.querySelector(
                    'button[type="submit"]'
                );

            if (removeButton) {

                removeButton.disabled =
                    requestPending ||
                    hasSelectedPicture;
            }

            [

                fullnameInput,

                usernameInput,

                currentPassword,

                newPassword,

                confirmPassword

            ].forEach(input => {

                input.readOnly = requestPending;
            });

            pictureInput.disabled = requestPending;

            document.querySelectorAll(
                "[data-password-toggle]"
            ).forEach(button => {

                button.disabled = requestPending;
            });
        }

        function setButtonLoading(
            button,
            loading,
            loadingText = config.saving
        ) {

            if (!button) return;

            const textElement =
                button.querySelector("span");

            if (loading) {

                button.classList.add("is-loading");

                button.setAttribute(
                    "aria-busy",
                    "true"
                );

                if (textElement) {

                    button.dataset.originalText =
                        textElement.textContent;

                    textElement.textContent =
                        loadingText;
                }

            } else {

                button.classList.remove("is-loading");

                button.removeAttribute("aria-busy");

                if (
                    textElement &&
                    button.dataset.originalText
                ) {

                    textElement.textContent =
                        button.dataset.originalText;

                    delete button.dataset.originalText;
                }
            }
        }

        // ==========================================
        // 8. SAFE IMAGE URL
        // ==========================================

        function safeImageUrl(value) {

            if (
                typeof value !== "string" ||
                !value
            ) return null;

            try {

                const url = new URL(
                    value,
                    window.location.href
                );

                if (
                    url.origin !==
                    window.location.origin
                ) return null;

                return url.href;

            } catch (error) {

                return null;
            }
        }

        // ==========================================
        // 9. LIVE PROFILE UPDATE
        // ==========================================

        function renderAvatar(container, imageUrl) {

            const image = container.querySelector(
                "[data-profile-image]"
            );

            const initials = container.querySelector(
                "[data-profile-initials]"
            );

            if (initials) {

                initials.textContent =
                    profile.initials || "S";
            }

            if (!image) return;

            image.onerror = () => {

                image.hidden = true;

                if (initials) {

                    initials.hidden = false;
                }
            };

            if (imageUrl) {

                image.src = imageUrl;

                image.hidden = false;

                if (initials) {

                    initials.hidden = true;
                }

            } else {

                image.hidden = true;

                image.removeAttribute("src");

                if (initials) {

                    initials.hidden = false;
                }
            }
        }

        function renderProfile() {

            document.querySelectorAll(
                "[data-profile-fullname]"
            ).forEach(element => {

                element.textContent =
                    profile.fullname;
            });

            document.querySelectorAll(
                "[data-profile-username]"
            ).forEach(element => {

                element.textContent =
                    "@" + profile.username;
            });

            document.querySelectorAll(
                "[data-profile-initials]"
            ).forEach(element => {

                element.textContent =
                    profile.initials || "S";
            });

            const imageUrl =
                safeImageUrl(profile.image_url);

            document.querySelectorAll(
                "[data-profile-avatar]"
            ).forEach(container => {

                const isPicturePreview =
                    container.contains(picturePreview);

                if (
                    isPicturePreview &&
                    selectedPicture &&
                    previewUrl
                ) {

                    renderAvatar(
                        container,
                        previewUrl
                    );

                } else {

                    renderAvatar(
                        container,
                        imageUrl
                    );
                }
            });

            removePictureForm.hidden =
                !profile.has_profile_image;

            updateCsrfToken(
                profile.csrf_token
            );

            updateControlStates();
        }

        function applyProfile(updatedProfile) {

            if (
                !updatedProfile ||
                typeof updatedProfile !== "object"
            ) return;

            profile = {

                ...profile,

                ...updatedProfile
            };

            renderProfile();
        }

        // ==========================================
        // 10. PASSWORD RATE LIMIT
        // ==========================================

        function startPasswordLock(seconds) {

            const duration = Number(seconds);

            if (
                !Number.isFinite(duration) ||
                duration <= 0
            ) return;

            passwordLockUntil =
                Date.now() + duration * 1000;

            clearTimeout(passwordLockTimer);

            passwordLockTimer = setTimeout(() => {

                passwordLockUntil = 0;

                updateControlStates();

            }, duration * 1000);

            updateControlStates();
        }

        // ==========================================
        // 11. AJAX REQUEST HANDLER
        // ==========================================

        async function submitRequest(
            form,
            button,
            loadingText,
            prepareData = null,
            onSuccess = null
        ) {

            if (requestPending) return false;

            const formData = new FormData(form);

            if (profile.csrf_token) {

                formData.set(
                    "csrf_token",
                    profile.csrf_token
                );
            }

            if (prepareData) {

                prepareData(formData);
            }

            requestPending = true;

            updateControlStates();

            setButtonLoading(
                button,
                true,
                loadingText
            );

            form.setAttribute(
                "aria-busy",
                "true"
            );

            try {

                const response = await fetch(

                    window.location.pathname +
                    window.location.search,

                    {

                        method: "POST",

                        body: formData,

                        credentials: "same-origin",

                        cache: "no-store",

                        headers: {

                            Accept: "application/json",

                            "X-Requested-With":
                                "XMLHttpRequest"
                        }
                    }
                );

                const contentType =
                    response.headers.get(
                        "content-type"
                    ) || "";

                // Handle expired sessions.

                if (
                    response.status === 401 ||
                    response.redirected
                ) {

                    const loginUrl = new URL(
                        config.loginUrl,
                        window.location.origin
                    );

                    if (
                        loginUrl.origin !==
                        window.location.origin
                    ) {

                        throw new Error(
                            "Invalid login URL"
                        );
                    }

                    loginUrl.searchParams.set(
                        "reason",
                        "session_expired"
                    );

                    window.location.replace(
                        loginUrl.href
                    );

                    return false;
                }

                if (
                    !contentType.includes(
                        "application/json"
                    )
                ) {

                    throw new Error(
                        "Invalid server response"
                    );
                }

                const result =
                    await response.json();

                if (
                    response.status === 429 &&
                    formData.get("operation") ===
                    "change_password"
                ) {

                    startPasswordLock(
                        result.retry_after ||
                        response.headers.get(
                            "Retry-After"
                        )
                    );
                }

                if (
                    !response.ok ||
                    result.success !== true
                ) {

                    showToast(

                        result.message ||
                        config.serverError,

                        "error"
                    );

                    return false;
                }

                if (result.profile) {

                    applyProfile(result.profile);
                }

                if (onSuccess) {

                    onSuccess(result);
                }

                showToast(

                    result.message ||
                    (
                        isMalay
                            ? "Perubahan disimpan."
                            : "Changes saved."
                    ),

                    "success"
                );

                return true;

            } catch (error) {

                console.error(
                    "FCNFLS profile request failed:",
                    error
                );

                showToast(
                    config.serverError,
                    "error"
                );

                return false;

            } finally {

                requestPending = false;

                form.removeAttribute("aria-busy");

                setButtonLoading(
                    button,
                    false
                );

                updateControlStates();
            }
        }

        // ==========================================
        // 12. PERSONAL INFORMATION
        // ==========================================

        fullnameInput.addEventListener(
            "input",
            updateControlStates
        );

        usernameInput.addEventListener(
            "input",
            updateControlStates
        );

        discardInformationButton.addEventListener(
            "click",
            () => {

                if (requestPending) return;

                fullnameInput.value =
                    profile.fullname;

                usernameInput.value =
                    profile.username;

                updateControlStates();
            }
        );

        informationForm.addEventListener(
            "submit",
            async event => {

                event.preventDefault();

                if (
                    requestPending ||
                    !informationIsDirty()
                ) return;

                if (
                    !informationForm.reportValidity()
                ) return;

                await submitRequest(

                    informationForm,

                    saveInformationButton,

                    config.saving,

                    formData => {

                        formData.set(
                            "fullname",
                            fullnameInput.value.trim()
                        );

                        formData.set(
                            "username",
                            usernameInput.value.trim()
                        );
                    },

                    () => {

                        fullnameInput.value =
                            profile.fullname;

                        usernameInput.value =
                            profile.username;

                        fullnameInput.defaultValue =
                            profile.fullname;

                        usernameInput.defaultValue =
                            profile.username;
                    }
                );
            }
        );

        // ==========================================
        // 13. PROFILE PICTURE PREVIEW
        // ==========================================

        function releasePreviewUrl() {

            if (!previewUrl) return;

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;
        }

        function clearPictureSelection() {

            selectedPicture = null;

            releasePreviewUrl();

            pictureInput.value = "";

            pictureFilename.textContent =
                defaultPictureDescription;

            pictureEditor?.classList.remove(
                "has-selection",
                "is-dragging"
            );

            renderProfile();
        }

        function selectPicture(file) {

            if (requestPending || !file) return;

            if (
                !ALLOWED_IMAGE_TYPES.includes(
                    file.type
                )
            ) {

                showToast(
                    config.invalidImageType,
                    "error"
                );

                return;
            }

            if (
                file.size <= 0 ||
                file.size > MAX_IMAGE_SIZE
            ) {

                showToast(
                    config.imageTooLarge,
                    "error"
                );

                return;
            }

            releasePreviewUrl();

            selectedPicture = file;

            previewUrl =
                URL.createObjectURL(file);

            const previewContainer =
                picturePreview.closest(
                    "[data-profile-avatar]"
                );

            if (previewContainer) {

                renderAvatar(
                    previewContainer,
                    previewUrl
                );
            }

            const sizeInKB =
                Math.round(file.size / 1024);

            pictureFilename.textContent =
                `${file.name} · ${sizeInKB} KB`;

            pictureEditor?.classList.add(
                "has-selection"
            );

            updateControlStates();
        }

        choosePictureButton.addEventListener(
            "click",
            () => {

                if (requestPending) return;

                pictureInput.click();
            }
        );

        pictureInput.addEventListener(
            "change",
            () => {

                const file =
                    pictureInput.files?.[0];

                if (file) {

                    selectPicture(file);
                }

                // Allow selecting the same file again.

                pictureInput.value = "";
            }
        );

        cancelPictureButton.addEventListener(
            "click",
            () => {

                if (requestPending) return;

                clearPictureSelection();
            }
        );

        // ==========================================
        // 14. DRAG AND DROP
        // ==========================================

        if (pictureEditor) {

            let dragDepth = 0;

            pictureEditor.addEventListener(
                "dragenter",
                event => {

                    event.preventDefault();

                    if (requestPending) return;

                    dragDepth++;

                    pictureEditor.classList.add(
                        "is-dragging"
                    );
                }
            );

            pictureEditor.addEventListener(
                "dragover",
                event => {

                    event.preventDefault();

                    if (event.dataTransfer) {

                        event.dataTransfer.dropEffect =
                            requestPending
                                ? "none"
                                : "copy";
                    }
                }
            );

            pictureEditor.addEventListener(
                "dragleave",
                event => {

                    event.preventDefault();

                    dragDepth = Math.max(
                        0,
                        dragDepth - 1
                    );

                    if (dragDepth === 0) {

                        pictureEditor.classList.remove(
                            "is-dragging"
                        );
                    }
                }
            );

            pictureEditor.addEventListener(
                "drop",
                event => {

                    event.preventDefault();

                    dragDepth = 0;

                    pictureEditor.classList.remove(
                        "is-dragging"
                    );

                    if (requestPending) return;

                    const file =
                        event.dataTransfer?.files?.[0];

                    if (file) {

                        selectPicture(file);
                    }
                }
            );
        }

        // ==========================================
        // 15. UPLOAD PROFILE PICTURE
        // ==========================================

        pictureForm.addEventListener(
            "submit",
            async event => {

                event.preventDefault();

                if (
                    requestPending ||
                    !selectedPicture
                ) return;

                await submitRequest(

                    pictureForm,

                    uploadPictureButton,

                    config.uploading,

                    formData => {

                        formData.set(

                            "profile_picture",

                            selectedPicture,

                            selectedPicture.name
                        );
                    },

                    () => {

                        clearPictureSelection();
                    }
                );
            }
        );

        // ==========================================
        // 16. REMOVE PROFILE PICTURE
        // ==========================================

        removePictureForm.addEventListener(
            "submit",
            async event => {

                event.preventDefault();

                if (
                    requestPending ||
                    selectedPicture ||
                    !profile.has_profile_image
                ) return;

                const confirmed = window.confirm(
                    config.removeConfirmation
                );

                if (!confirmed) return;

                const button =
                    removePictureForm.querySelector(
                        'button[type="submit"]'
                    );

                await submitRequest(

                    removePictureForm,

                    button,

                    config.saving,

                    null,

                    () => {

                        clearPictureSelection();
                    }
                );
            }
        );

        // ==========================================
        // 17. PASSWORD VISIBILITY
        // ==========================================

        function setPasswordVisibility(
            button,
            visible
        ) {

            const input = get(
                button.dataset.passwordToggle
            );

            if (!input) return;

            input.type =
                visible ? "text" : "password";

            button.setAttribute(
                "aria-pressed",
                String(visible)
            );

            const label = visible

                ? config.hidePassword

                : config.showPassword;

            button.setAttribute(
                "aria-label",
                label
            );

            button.setAttribute(
                "title",
                label
            );

            replaceIcon(

                button,

                visible ? "eye-off" : "eye"
            );
        }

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

                    if (!input) return;

                    setPasswordVisibility(

                        button,

                        input.type === "password"
                    );
                }
            );
        });

        // ==========================================
        // 18. PASSWORD STRENGTH INDICATOR
        // ==========================================

        function passwordByteLength(value) {

            return new TextEncoder()
                .encode(value)
                .length;
        }

        function calculatePasswordStrength(value) {

            if (!value) return 0;

            const bytes =
                passwordByteLength(value);

            if (bytes < 12) return 1;

            if (
                bytes > 72 ||
                value.includes("\0")
            ) return 1;

            let score = 2;

            const characterGroups = [

                /[a-z]/.test(value),

                /[A-Z]/.test(value),

                /[0-9]/.test(value),

                /[^a-zA-Z0-9]/.test(value)

            ].filter(Boolean).length;

            if (
                bytes >= 16 ||
                characterGroups >= 3
            ) {

                score++;
            }

            if (
                bytes >= 20 ||
                (
                    bytes >= 16 &&
                    characterGroups >= 3
                )
            ) {

                score++;
            }

            return Math.min(score, 4);
        }

        function updatePasswordMeter() {

            if (!passwordMeter) return;

            const strength =
                calculatePasswordStrength(
                    newPassword.value
                );

            const colors = [

                "#E5E7EB",

                "#EF4444",

                "#F59E0B",

                "#FAB61A",

                "#22C55E"
            ];

            passwordMeter.dataset.strength =
                String(strength);

            passwordMeter.querySelectorAll(
                "span"
            ).forEach((segment, index) => {

                const active =
                    index < strength;

                segment.classList.toggle(
                    "is-active",
                    active
                );

                segment.style.backgroundColor =
                    active
                        ? colors[strength]
                        : "";
            });
        }

        newPassword.addEventListener(
            "input",
            updatePasswordMeter
        );

        // ==========================================
        // 19. PASSWORD VALIDATION
        // ==========================================

        function validatePassword() {

            const current =
                currentPassword.value;

            const next =
                newPassword.value;

            const confirmation =
                confirmPassword.value;

            const bytes =
                passwordByteLength(next);

            if (
                !current ||
                passwordByteLength(current) > 72 ||
                current.includes("\0")
            ) {

                showToast(

                    isMalay

                        ? "Masukkan kata laluan semasa yang sah."

                        : "Enter a valid current password.",

                    "error"
                );

                currentPassword.focus();

                return false;
            }

            if (
                bytes < 12 ||
                bytes > 72 ||
                next.includes("\0")
            ) {

                showToast(
                    config.invalidNewPassword,
                    "error"
                );

                newPassword.focus();

                return false;
            }

            if (next !== confirmation) {

                showToast(
                    config.passwordMismatch,
                    "error"
                );

                confirmPassword.focus();

                return false;
            }

            if (current === next) {

                showToast(

                    isMalay

                        ? "Pilih kata laluan yang berbeza."

                        : "Choose a different password.",

                    "error"
                );

                newPassword.focus();

                return false;
            }

            return true;
        }

        // ==========================================
        // 20. CHANGE PASSWORD
        // ==========================================

        passwordForm.addEventListener(
            "submit",
            async event => {

                event.preventDefault();

                if (
                    requestPending ||
                    Date.now() < passwordLockUntil
                ) return;

                if (
                    !passwordForm.reportValidity() ||
                    !validatePassword()
                ) return;

                await submitRequest(

                    passwordForm,

                    changePasswordButton,

                    config.saving,

                    null,

                    () => {

                        currentPassword.value = "";

                        newPassword.value = "";

                        confirmPassword.value = "";

                        passwordToggles.forEach(
                            button => {

                                setPasswordVisibility(
                                    button,
                                    false
                                );
                            }
                        );

                        updatePasswordMeter();
                    }
                );
            }
        );

        // ==========================================
        // 21. THEME PREFERENCES
        // ==========================================

        const themeOptions =
            document.querySelectorAll(
                "[data-profile-theme]"
            );

        function getCurrentTheme() {

            return root.classList.contains("dark")

                ? "dark"

                : "light";
        }

        function syncThemeOptions() {

            const currentTheme =
                getCurrentTheme();

            themeOptions.forEach(button => {

                const active =

                    button.dataset.profileTheme ===
                    currentTheme;

                button.classList.toggle(
                    "is-active",
                    active
                );

                button.setAttribute(
                    "aria-pressed",
                    String(active)
                );
            });
        }

        function applyProfileTheme(theme) {

            if (
                theme !== "light" &&
                theme !== "dark"
            ) return;

            if (theme === getCurrentTheme()) {

                syncThemeOptions();

                return;
            }

            // Reuse app.js theme functionality.

            const navbarThemeToggle =
                document.querySelector(
                    "[data-theme-toggle]"
                );

            if (navbarThemeToggle) {

                navbarThemeToggle.click();

            } else {

                root.classList.toggle(
                    "dark",
                    theme === "dark"
                );

                root.dataset.theme = theme;

                root.style.colorScheme = theme;

                try {

                    localStorage.setItem(
                        THEME_KEY,
                        theme
                    );

                } catch (error) {

                    // Browser storage unavailable.
                }
            }

            syncThemeOptions();
        }

        themeOptions.forEach(button => {

            button.addEventListener(
                "click",
                () => {

                    applyProfileTheme(
                        button.dataset.profileTheme
                    );
                }
            );
        });

        // Detect theme changes from the navbar.

        const themeObserver =
            new MutationObserver(
                syncThemeOptions
            );

        themeObserver.observe(root, {

            attributes: true,

            attributeFilter: [
                "class",
                "data-theme"
            ]
        });

        // Synchronise theme across browser tabs.

        window.addEventListener(
            "storage",
            event => {

                if (event.key !== THEME_KEY) return;

                const theme =

                    event.newValue === "dark"

                        ? "dark"

                        : "light";

                applyProfileTheme(theme);
            }
        );

        // ==========================================
        // 22. ACTIVE SECTION NAVIGATION
        // ==========================================

        const navigationLinks = Array.from(

            document.querySelectorAll(
                "[data-profile-nav]"
            )
        );

        const navigationSections =
            navigationLinks.map(link => {

                const id = link.hash.slice(1);

                return {

                    link,

                    section: get(id)
                };

            }).filter(item => item.section);

        function setActiveSection(id) {

            navigationSections.forEach(item => {

                const active =
                    item.section.id === id;

                item.link.classList.toggle(
                    "is-active",
                    active
                );

                if (active) {

                    item.link.setAttribute(
                        "aria-current",
                        "location"
                    );

                } else {

                    item.link.removeAttribute(
                        "aria-current"
                    );
                }
            });
        }

        function getScrollOffset() {

            const header = get("site-header");

            return (

                header?.getBoundingClientRect()
                    .height || 76

            ) + 28;
        }

        function updateActiveSection() {

            if (!navigationSections.length) return;

            const offset =
                getScrollOffset() + 35;

            let activeSection =
                navigationSections[0].section;

            navigationSections.forEach(item => {

                const rect =
                    item.section.getBoundingClientRect();

                if (rect.top <= offset) {

                    activeSection = item.section;
                }
            });

            setActiveSection(
                activeSection.id
            );
        }

        function scrollToSection(section) {

            const position =

                section.getBoundingClientRect().top +

                window.scrollY -

                getScrollOffset();

            window.scrollTo({

                top: Math.max(0, position),

                behavior: reducedMotion

                    ? "instant"

                    : "smooth"
            });
        }

        navigationSections.forEach(item => {

            item.link.addEventListener(
                "click",
                event => {

                    event.preventDefault();

                    setActiveSection(
                        item.section.id
                    );

                    scrollToSection(
                        item.section
                    );

                    history.replaceState(

                        history.state,

                        "",

                        "#" + item.section.id
                    );
                }
            );
        });

        const avatarEdit =
            document.querySelector(
                ".sp-avatar-edit"
            );

        avatarEdit?.addEventListener(
            "click",
            event => {

                const section =
                    get("profile-picture");

                if (!section) return;

                event.preventDefault();

                scrollToSection(section);

                setActiveSection(section.id);
            }
        );

        let scrollFramePending = false;

        window.addEventListener(
            "scroll",
            () => {

                if (scrollFramePending) return;

                scrollFramePending = true;

                requestAnimationFrame(() => {

                    updateActiveSection();

                    scrollFramePending = false;
                });
            },
            { passive: true }
        );

        window.addEventListener(
            "resize",
            updateActiveSection
        );

        // ==========================================
        // 23. INTERACTIVE PROFILE COVER
        // ==========================================

        const cover =
            document.querySelector(".sp-cover");

        const coverGlow =
            document.querySelector(".sp-cover-glow");

        const coverRoute =
            document.querySelector(".sp-cover-route");

        if (
            cover &&
            !reducedMotion &&
            window.matchMedia(
                "(pointer: fine)"
            ).matches
        ) {

            cover.addEventListener(
                "pointermove",
                event => {

                    const rect =
                        cover.getBoundingClientRect();

                    const x =

                        (event.clientX - rect.left) /

                        rect.width;

                    const y =

                        (event.clientY - rect.top) /

                        rect.height;

                    cover.style.setProperty(
                        "--pointer-x",
                        `${x * 100}%`
                    );

                    cover.style.setProperty(
                        "--pointer-y",
                        `${y * 100}%`
                    );

                    if (coverGlow) {

                        coverGlow.style.translate =

                            `${(x - 0.5) * 40}px ` +

                            `${(y - 0.5) * 25}px`;
                    }

                    if (coverRoute) {

                        coverRoute.style.translate =

                            `${(x - 0.5) * 12}px ` +

                            `${(y - 0.5) * 8}px`;
                    }
                }
            );

            cover.addEventListener(
                "pointerleave",
                () => {

                    cover.style.setProperty(
                        "--pointer-x",
                        "50%"
                    );

                    cover.style.setProperty(
                        "--pointer-y",
                        "50%"
                    );

                    if (coverGlow) {

                        coverGlow.style.translate = "";
                    }

                    if (coverRoute) {

                        coverRoute.style.translate = "";
                    }
                }
            );
        }

        // ==========================================
        // 24. INITIALISATION
        // ==========================================

        updateCsrfToken(
            profile.csrf_token
        );

        renderProfile();

        updateControlStates();

        updatePasswordMeter();

        syncThemeOptions();

        updateActiveSection();

        refreshIcons();

        console.info(
            "FCNFLS Student Profile initialised."
        );

    });

})();
