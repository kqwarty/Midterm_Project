/* ============================================================
   RESET PASSWORD PAGE script — Patealawa Milk Tea
   Interactions: password eye toggles, token check, validation,
   updating the stored account password.
   Connected pages: forgot.php (invalid token), success.php
   ============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  /* ---------- 1. Password visibility toggles (eye / eye-off) ---------- */
  document.querySelectorAll(".eye-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const wrap = btn.closest(".input-wrap");
      const input = wrap.querySelector(".input");
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      wrap.classList.toggle("visible", show);
    });
  });

  /* ---------- 2. Staggered entrance animation ---------- */
  document.querySelectorAll(".auth-form > *").forEach((el, i) => {
    el.classList.add("fade-up");
    el.style.animationDelay = `${i * 0.08}s`;
  });

  const showError = (msg) => {
    const el = document.querySelector(".error-box");
    el.textContent = msg;
    el.classList.remove("show");
    void el.offsetWidth;
    el.classList.add("show");
  };

  /* ---------- 4. Token check (link opened from the "email") ---------- */
  const params = new URLSearchParams(window.location.search);
  const token = params.get("token");
  if (!token) {
    showError("This reset link is missing or invalid. Request a new one on the Forgot Password page.");
    document.getElementById("reset-form").style.display = "none";
    setTimeout(() => (window.location.href = "forgot.php"), 2500);
  }

  /* ---------- 5. Reset flow ---------- */
  document.getElementById("reset-form").addEventListener("submit", (e) => {
    e.preventDefault();
    const newPassword = document.getElementById("new-password").value;
    const confirm = document.getElementById("confirm").value;

    if (newPassword !== confirm) return showError("Passwords do not match.");
    if (newPassword.length < 4) return showError("Password must be at least 4 characters.");

    const accounts = window.PatealawaAccounts.getAccounts();
    const params = new URLSearchParams(window.location.search);
    const identifier = params.get("identifier") || sessionStorage.getItem("patealawaResetIdentifier");
    const accountIndex = identifier
      ? accounts.findIndex(account => window.PatealawaAccounts.normalizeIdentifier(
        account.identifier || account.email || account.phone
      ) === window.PatealawaAccounts.normalizeIdentifier(identifier))
      : accounts.length === 1 ? 0 : -1;

    if (accountIndex < 0) {
      showError("Choose the account to reset by starting again from Forgot Password.");
      return;
    }

    if (accounts[accountIndex].backendManaged) {
      showError("Password reset for PHP accounts is not configured. Contact the site administrator.");
      return;
    }

    accounts[accountIndex].password = newPassword;
    try {
      window.PatealawaAccounts.saveAccounts(accounts);
      sessionStorage.removeItem("patealawaResetIdentifier");
    } catch (error) {
      showError("Unable to save the new password in this browser.");
      return;
    }
    window.location.href = "success.php";
  });
});
