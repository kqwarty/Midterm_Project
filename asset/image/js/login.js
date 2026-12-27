
document.addEventListener("DOMContentLoaded", () => {

    const loginForm = document.getElementById("login-form");
    const identifierInput = document.getElementById("email");
    const passwordInput = document.getElementById("password");
    const errorBox = document.querySelector(".error-box");
    const successBox = document.querySelector(".success-box");

    // Show or hide password
    document.querySelectorAll(".eye-btn").forEach((button) => {
        button.addEventListener("click", () => {
            const wrapper = button.closest(".input-wrap");
            const password = wrapper.querySelector(".input");
            const showPassword = password.type === "password";

            password.type = showPassword ? "text" : "password";
            wrapper.classList.toggle("visible", showPassword);

            button.setAttribute(
                "aria-label",
                showPassword ? "Hide password" : "Show password"
            );

            button.setAttribute("aria-pressed", String(showPassword));
        });
    });

    // Entrance animation
    document.querySelectorAll(".auth-form > *").forEach((element, index) => {
        element.classList.add("fade-up");
        element.style.animationDelay = `${index * 0.08}s`;
    });

    function recordCustomerLogin(account) {
        const identifier = account.identifier || account.email || account.phone;
        const normalizedIdentifier = window.PatealawaAccounts.normalizeIdentifier(identifier);
        const email = account.email || (!account.authProvider && identifier.includes("@") ? identifier : "");
        const phone = account.phone || (!account.authProvider && !email ? identifier : "");
        const now = Date.now();
        let customers = [];
        let profile = {};

        try {
            const savedCustomers = JSON.parse(
                localStorage.getItem("patealawaCustomers") || "[]"
            );
            customers = Array.isArray(savedCustomers) ? savedCustomers : [];
            profile = JSON.parse(
                localStorage.getItem(window.PatealawaStorage.key("patealawaProfile")) || "{}"
            ) || {};
        } catch (error) {
            customers = [];
            profile = {};
        }

        const profileMatches = (email && window.PatealawaAccounts.normalizeIdentifier(profile.email) === normalizedIdentifier) ||
            (phone && window.PatealawaAccounts.normalizeIdentifier(profile.phone) === normalizedIdentifier);
        const customer = customers.find(
            entry => window.PatealawaAccounts.normalizeIdentifier(
                entry.identifier || entry.email || entry.phone
            ) === normalizedIdentifier
        );
        const name = profileMatches && profile.name
            ? profile.name.trim()
            : account.username || "Customer";

        if (customer) {
            customer.name = name;
            customer.identifier = normalizedIdentifier;
            customer.email = email;
            customer.phone = phone;
            customer.lastLoginAt = now;
            customer.loginCount = (Number(customer.loginCount) || 0) + 1;
        } else {
            customers.push({
                name,
                identifier: normalizedIdentifier,
                email,
                phone,
                firstLoginAt: now,
                lastLoginAt: now,
                loginCount: 1
            });
        }

        try {
            localStorage.setItem("patealawaCustomers", JSON.stringify(customers));
        } catch (error) {
            console.warn("Could not save customer login history.", error);
        }
    }

    // Display error message
    function showError(message) {
        successBox.classList.remove("show");

        errorBox.textContent = message;
        errorBox.classList.remove("show");

        void errorBox.offsetWidth;
        errorBox.classList.add("show");
    }

    // Display success message
    function showSuccess(message) {
        errorBox.classList.remove("show");
        successBox.textContent = message;
        successBox.classList.add("show");
    }

    function saveAuthenticatedAccount(account) {
        try {
            const accounts = window.PatealawaAccounts.getAccounts();
            const normalizedIdentifier = window.PatealawaAccounts.normalizeIdentifier(account.identifier);
            const existingIndex = accounts.findIndex(entry =>
                window.PatealawaAccounts.normalizeIdentifier(
                    entry.identifier || entry.email || entry.phone
                ) === normalizedIdentifier
            );
            if (existingIndex < 0) accounts.push(account);
            else accounts[existingIndex] = { ...accounts[existingIndex], ...account };
            window.PatealawaAccounts.saveAccounts(accounts);
            localStorage.setItem("patealawaCurrentAccount", normalizedIdentifier);
            recordCustomerLogin(account);
        } catch (error) {
            console.warn("Could not save the signed-in account locally.", error);
        }
    }

    function completeLogin(account, message) {
        saveAuthenticatedAccount(account);
        showSuccess(message);
        loginForm.querySelector('button[type="submit"]').disabled = true;
        setTimeout(() => {
            window.location.href = "MenuMilk.php";
        }, 1000);
    }

    // Handle login submission
    loginForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        const identifier = identifierInput.value.trim();
        const password = passwordInput.value;
        errorBox.classList.remove("show");
        successBox.classList.remove("show");

        if (!identifier || !password) {
            showError("Please enter your email or phone number and password.");
            return;
        }

        let account;
        try {
            const result = await window.PatealawaApi.request("login", "POST", {
                identifier,
                password
            });
            account = { ...result.account, backendManaged: true };
        } catch (error) {
            showError(error.message);
            return;
        }

        completeLogin(account, "Login successful! Opening the milk tea menu...");
    });

});
