document.addEventListener("DOMContentLoaded", function () {
    const profileForm = document.getElementById("profileForm");
    const profileMessage = document.getElementById("profileMessage");
    const toast = document.getElementById("toast");
    const cartCount = document.getElementById("cartCount");
    const photoInput = document.getElementById("profilePhoto");
    const profileAvatar = document.getElementById("profileAvatar");
    const avatarPlaceholder = document.getElementById("avatarPlaceholder");
    const profileIcon = document.getElementById("profileIcon");
    const profileIconImage = document.getElementById("profileIconImage");
    const profileIconPlaceholder = document.getElementById("profileIconPlaceholder");
    const logoutButton = document.getElementById("logoutButton");
    const logoutMessage = document.getElementById("logoutMessage");
    let profilePhoto = "";

    function displayProfilePhoto(photo) {
        profilePhoto = photo || "";
        if (profilePhoto) {
            profileAvatar.src = profilePhoto;
            profileAvatar.hidden = false;
            avatarPlaceholder.hidden = true;
            profileIconImage.src = profilePhoto;
            profileIconImage.hidden = false;
            profileIconPlaceholder.hidden = true;
            return;
        }

        profileAvatar.hidden = true;
        avatarPlaceholder.hidden = false;
        profileIconImage.hidden = true;
        profileIconPlaceholder.hidden = false;
    }

    async function loadProfile() {
        try {
            const result = await window.PatealawaApi.request("account-profile", "GET");
            const profile = result.profile;
            document.getElementById("profileName").value = profile.name || "";
            document.getElementById("profileEmail").value = profile.email || "";
            document.getElementById("profilePhone").value = profile.phone || "";
            document.getElementById("profileAddress").value = profile.address || "";
            displayProfilePhoto(profile.profilePhoto || "");
            if (profileMessage) profileMessage.textContent = "";
        } catch (error) {
            if (profileMessage) profileMessage.textContent = error.message;
        }
    }

    if (profileIcon && photoInput) {
        profileIcon.addEventListener("click", function () {
            photoInput.click();
        });

        photoInput.addEventListener("change", function () {
            const file = photoInput.files && photoInput.files[0];
            if (!file) return;
            if (file.type !== "image/jpeg" && file.type !== "image/png" && file.type !== "image/webp") {
                showToast("Choose a JPEG, PNG, or WebP image.");
                photoInput.value = "";
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                showToast("Choose an image smaller than 5 MB.");
                photoInput.value = "";
                return;
            }

            const reader = new FileReader();
            reader.addEventListener("load", function () {
                const image = new Image();
                image.addEventListener("load", function () {
                    const canvas = document.createElement("canvas");
                    const size = 256;
                    const scale = Math.min(size / image.width, size / image.height, 1);
                    canvas.width = Math.max(1, Math.round(image.width * scale));
                    canvas.height = Math.max(1, Math.round(image.height * scale));
                    const context = canvas.getContext("2d");
                    if (!context) {
                        showToast("Could not process that image.");
                        return;
                    }
                    context.drawImage(image, 0, 0, canvas.width, canvas.height);
                    displayProfilePhoto(canvas.toDataURL("image/jpeg", 0.8));
                    if (profileMessage) profileMessage.textContent = "Save your profile to keep this photo.";
                });
                image.addEventListener("error", function () {
                    showToast("Could not load that image.");
                });
                image.src = String(reader.result || "");
            });
            reader.addEventListener("error", function () {
                showToast("Could not read that image.");
            });
            reader.readAsDataURL(file);
        });
    }

    if (profileForm) {
        profileForm.addEventListener("input", function () {
            if (profileMessage) profileMessage.textContent = "You have unsaved profile changes.";
        });

        profileForm.addEventListener("submit", async function (event) {
            event.preventDefault();
            const submitButton = profileForm.querySelector('button[type="submit"]');
            if (submitButton) submitButton.disabled = true;

            try {
                const result = await window.PatealawaApi.request("account-profile", "PATCH", {
                    name: document.getElementById("profileName").value.trim(),
                    email: document.getElementById("profileEmail").value.trim(),
                    phone: document.getElementById("profilePhone").value.trim(),
                    address: document.getElementById("profileAddress").value.trim(),
                    profilePhoto
                });
                displayProfilePhoto(result.profile.profilePhoto || "");
                if (profileMessage) profileMessage.textContent = "Profile saved to your account.";
                showToast("Profile saved successfully!");
            } catch (error) {
                if (profileMessage) profileMessage.textContent = error.message;
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        });
    }

    if (logoutButton) {
        logoutButton.addEventListener("click", async function () {
            logoutButton.disabled = true;
            logoutButton.textContent = "Logging out…";
            if (logoutMessage) logoutMessage.textContent = "";

            try {
                await window.PatealawaApi.request("logout", "POST");
                localStorage.removeItem("patealawaCurrentAccount");
                window.location.href = "login.php";
            } catch (error) {
                logoutButton.disabled = false;
                logoutButton.textContent = "Log Out";
                if (logoutMessage) logoutMessage.textContent = error.message;
            }
        });
    }

    function updateCartCount() {
        try {
            const cart = JSON.parse(
                localStorage.getItem(window.PatealawaStorage.key("patealawaCart")) || "[]"
            );
            const totalItems = Array.isArray(cart)
                ? cart.reduce(function (total, item) {
                    return total + (Number(item.quantity) || 0);
                }, 0)
                : 0;
            if (cartCount) cartCount.textContent = String(totalItems);
        } catch (error) {
            if (cartCount) cartCount.textContent = "0";
        }
    }

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add("show");
        setTimeout(function () {
            toast.classList.remove("show");
        }, 2500);
    }

    loadProfile();
    updateCartCount();
});
