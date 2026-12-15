const setHidden = (element, hidden) => {
    if (element) element.hidden = hidden;
};

const setError = (root, message = "") => {
    const element = root.querySelector("[data-passkey-error]");
    if (!element) return;
    element.textContent = message;
    setHidden(element, !message);
};

const initializeVerify = (root) => {
    const submit = root.querySelector("[data-passkey-submit]");
    const idle = root.querySelector("[data-passkey-idle]");
    const loading = root.querySelector("[data-passkey-loading]");
    if (!submit || root.dataset.initialized) return;
    root.dataset.initialized = "true";

    if (!window.Passkeys?.isSupported()) return;
    setHidden(root, false);
    submit.addEventListener("click", async () => {
        submit.disabled = true;
        setHidden(idle, true);
        setHidden(loading, false);
        setError(root);
        try {
            const response = await window.Passkeys.verify({
                routes: {
                    options: root.dataset.optionsRoute,
                    submit: root.dataset.submitRoute,
                },
            });
            window.Livewire?.navigate(response.redirect || "/dashboard");
        } catch (error) {
            if (error?.constructor?.name !== "UserCancelledError") {
                setError(
                    root,
                    error?.message || "No fue posible autenticarte.",
                );
            }
        } finally {
            submit.disabled = false;
            setHidden(idle, false);
            setHidden(loading, true);
        }
    });
};

const defaultPasskeyName = () => {
    const browser = [
        [/Edg|Edge/, "Edge"],
        [/OPR|Opera|OPiOS/, "Opera"],
        [/Firefox|FxiOS/, "Firefox"],
        [/Chrome|CriOS/, "Chrome"],
        [/Safari/, "Safari"],
    ].find(([pattern]) => pattern.test(navigator.userAgent))?.[1];
    const os = [
        [/iPhone/, "iPhone"],
        [/iPad|Macintosh(?=.*Mobile)/, "iPad"],
        [/Android/, "Android"],
        [/Mac/, "Mac"],
        [/Windows/, "Windows"],
    ].find(([pattern]) => pattern.test(navigator.userAgent))?.[1];
    return [browser, os].filter(Boolean).join(" on ");
};

const initializeRegistration = (root) => {
    if (root.dataset.initialized) return;
    root.dataset.initialized = "true";
    const supported = Boolean(window.Passkeys?.isSupported());
    const start = root.querySelector("[data-passkey-registration-start]");
    const unsupported = root.querySelector("[data-passkey-unsupported]");
    const form = root.querySelector("[data-passkey-registration-form]");
    const name = root.querySelector("[data-passkey-name] input");
    const show = root.querySelector("[data-passkey-show-form]");
    const register = root.querySelector("[data-passkey-register]");
    const cancel = root.querySelector("[data-passkey-cancel]");

    setHidden(unsupported, supported);
    setHidden(start, !supported);
    if (!supported || !form || !name || !show || !register || !cancel) return;
    name.value = defaultPasskeyName();

    show.addEventListener("click", () => {
        setHidden(start, true);
        setHidden(form, false);
        name.focus();
    });
    cancel.addEventListener("click", () => {
        setHidden(form, true);
        setHidden(start, false);
        setError(root);
    });
    register.addEventListener("click", async () => {
        if (!name.value.trim()) return;
        register.disabled = true;
        setError(root);
        try {
            await window.Passkeys.register({ name: name.value.trim() });
            const component = root.closest("[wire\\:id]");
            const wireId = component?.getAttribute("wire:id");
            window.Livewire?.find(wireId)?.call("loadPasskeys");
            name.value = "";
            setHidden(form, true);
            setHidden(start, false);
        } catch (error) {
            if (error?.constructor?.name !== "UserCancelledError") {
                setError(
                    root,
                    error?.message || "No fue posible registrar la llave.",
                );
            }
        } finally {
            register.disabled = false;
        }
    });
};

const initializePasskeyComponents = () => {
    document
        .querySelectorAll("[data-passkey-verify]")
        .forEach(initializeVerify);
    document
        .querySelectorAll("[data-passkey-registration]")
        .forEach(initializeRegistration);
};

window.addEventListener("passkeys:ready", initializePasskeyComponents);
document.addEventListener("DOMContentLoaded", initializePasskeyComponents);
document.addEventListener("livewire:navigated", initializePasskeyComponents);
