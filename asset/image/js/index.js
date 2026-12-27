
document.addEventListener("DOMContentLoaded", function () {
    const toast = document.getElementById("toast");

    function showToast(message) {
        if (!toast) return;

        toast.textContent = message;
        toast.classList.add("show");

        window.setTimeout(function () {
            toast.classList.remove("show");
        }, 2500);
    }

    // Homepage entrance animation
    document.querySelectorAll(".animate").forEach(function (element, index) {
        element.style.animationDelay = (index * 0.15) + "s";
    });

    // Button feedback for links that need login first
    document.querySelectorAll('a[href="login.php"]').forEach(function (link) {
        link.addEventListener("click", function () {
            // Navigation to login.php proceeds normally.
        });
    });

    // Show a welcome message when the homepage loads
    const accountName = document.body.dataset.accountName;
    showToast(accountName
        ? "Welcome back, " + accountName + "!"
        : "Welcome to PaTealawa Milk Tea!");
});
