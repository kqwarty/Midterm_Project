document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("admin-login-form");
    const username = document.getElementById("username");
    const password = document.getElementById("password");
    const errorBox = document.querySelector(".error-box");
    const successBox = document.querySelector(".success-box");

    form.addEventListener("submit", async event => {
        event.preventDefault();
        errorBox.classList.remove("show");
        successBox.classList.remove("show");

        if (!username.value.trim() || !password.value) {
            errorBox.textContent = "Enter your administrator username and password.";
            errorBox.classList.add("show");
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            await window.PatealawaApi.request("admin-login", "POST", {
                username: username.value.trim(),
                password: password.value
            });
            window.location.href = "AdminDashboard.php";
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.classList.add("show");
            button.disabled = false;
        }
    });
});
