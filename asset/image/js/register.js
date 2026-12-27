
document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("register-form");
    const usernameInput = document.getElementById("username");
    const identifierInput = document.getElementById("identifier");
    const passwordInput = document.getElementById("password");
    const confirmInput = document.getElementById("confirm");
    const termsInput = document.getElementById("terms");

    const errorBox = document.querySelector(".error-box");
    const successBox = document.querySelector(".success-box");

    // Show or hide each password field
    document.querySelectorAll(".eye-btn").forEach((button) => {
        button.addEventListener("click", () => {
            const wrapper = button.closest(".input-wrap");
            const input = wrapper.querySelector(".input");
            const show = input.type === "password";

            input.type = show ? "text" : "password";
            wrapper.classList.toggle("visible", show);

            button.setAttribute(
                "aria-label",
                show ? "Hide password" : "Show password"
            );

            button.setAttribute("aria-pressed", String(show));
        });
    });

    // Staggered entrance animation
    document.querySelectorAll(".auth-form > *").forEach((element, index) => {
        element.classList.add("fade-up");
        element.style.animationDelay = `${index * 0.08}s`;
    });

    function showError(message) {
        successBox.classList.remove("show");
        errorBox.textContent = message;
        errorBox.classList.remove("show");

        void errorBox.offsetWidth;
        errorBox.classList.add("show");
    }

    function showSuccess(message) {
        errorBox.classList.remove("show");
        successBox.textContent = message;
        successBox.classList.add("show");
    }

    // Register account
    form.addEventListener("submit", async (event) => {
        event.preventDefault();

        const username = usernameInput.value.trim();
        const identifier = identifierInput.value.trim();
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        const acceptedTerms = termsInput.checked;

        errorBox.classList.remove("show");
        successBox.classList.remove("show");

        if (!username || !identifier || !password || !confirm) {
            showError("Please complete all fields.");
            return;
        }

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const normalizedPhone = identifier.replace(/[^\d+]/g, "");
        const isEmail = emailPattern.test(identifier);
        const isPhone = /^\+?\d{7,15}$/.test(normalizedPhone);

        if (!isEmail && !isPhone) {
            showError("Enter a valid email address or phone number.");
            return;
        }

        if (password.length < 4) {
            showError("Password must contain at least 4 characters.");
            return;
        }

        if (password !== confirm) {
            showError("Passwords do not match.");
            return;
        }

        if (!acceptedTerms) {
            showError("Please agree to the Terms and Privacy Policy.");
            return;
        }

        const account = {
            username,
            identifier: window.PatealawaAccounts.normalizeIdentifier(identifier),
            email: isEmail ? identifier.toLowerCase() : "",
            phone: isPhone ? normalizedPhone : "",
            password
        };

        try {
            await window.PatealawaApi.request("register", "POST", account);
        } catch (error) {
            showError(error.message);
            return;
        }

        showSuccess("Account created successfully! Redirecting to login...");

        form.querySelector('button[type="submit"]').disabled = true;

        setTimeout(() => {
            window.location.href = "login.php";
        }, 1500);
    });

});
