(() => {
    const apiUrl = "../api/index.php";
    const fastApiUrl = "http://localhost:8000/api/v1";
    const fastApiActions = {
        "admin-login": "/auth/admin/login",
        "admin-session": "/auth/admin/session",
        "admin-logout": "/auth/admin/logout",
        "register": "/auth/customers/register",
        "login": "/auth/customers/login",
        "account-session": "/auth/customers/session",
        "logout": "/auth/customers/logout",
        "account-profile": "/customer/profile",
        "menu-products": "/menu/products",
        "admin-products": "/admin/products",
        "admin-inventory": "/admin/inventory",
        "admin-customers": "/admin/customers",
        "admin-orders": "/admin/orders",
        "admin-trash": "/admin/trash",
        "store-settings": "/store/settings",
        "admin-settings": "/admin/settings",
        "admin-videos": "/admin/videos",
        "orders": "/customer/orders"
    };
    const dualLoginActions = new Set(["admin-login", "login"]);
    const dualLogoutActions = new Set(["admin-logout", "logout"]);

    async function parseResponse(response, label) {
        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error(`${label} returned an invalid response.`);
        }
        if (!response.ok) {
            throw new Error(result.error || result.detail || `${label} request failed (${response.status}).`);
        }
        return result;
    }

    async function phpRequest(action, method, data) {
        let response;
        try {
            response = await fetch(`${apiUrl}?action=${encodeURIComponent(action)}`, {
                method,
                credentials: "same-origin",
                headers: data ? { "Content-Type": "application/json" } : {},
                body: data ? JSON.stringify(data) : undefined
            });
        } catch (error) {
            const unavailable = new Error("The PHP API could not be reached.");
            unavailable.backendUnavailable = true;
            throw unavailable;
        }
        return parseResponse(response, "The PHP API");
    }

    async function fastApiRequest(path, method, data) {
        let response;
        try {
            response = await fetch(`${fastApiUrl}${path}`, {
                method,
                credentials: "include",
                headers: data ? { "Content-Type": "application/json" } : {},
                body: data ? JSON.stringify(data) : undefined
            });
        } catch (error) {
            const unavailable = new Error("The FastAPI service could not be reached. Start it on port 8000.");
            unavailable.backendUnavailable = true;
            throw unavailable;
        }

        return parseResponse(response, "FastAPI");
    }

    async function request(action, method, data) {
        const path = fastApiActions[action];
        if (!path) return phpRequest(action, method, data);

        const result = await fastApiRequest(path, method, data);
        if (dualLoginActions.has(action)) {
            await phpRequest(action, method, data);
        } else if (dualLogoutActions.has(action)) {
            await phpRequest(action, method, data);
        }
        return result;
    }

    async function cartRequest(action, method, data) {
        let response;
        try {
            response = await fetch(`${fastApiUrl}/cart?action=${encodeURIComponent(action)}`, {
                method,
                credentials: "include",
                headers: data ? { "Content-Type": "application/json" } : {},
                body: data ? JSON.stringify(data) : undefined
            });
        } catch (error) {
            throw new Error("The FastAPI cart service could not be reached.");
        }
        return parseResponse(response, "FastAPI cart");
    }

    window.PatealawaApi = {
        request,
        cartRequest,
        isUnavailable: error => Boolean(error && error.backendUnavailable)
    };
})();
