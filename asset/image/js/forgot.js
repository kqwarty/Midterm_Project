/* ============================================================
   FORGOT PASSWORD PAGE script — Patealawa Milk Tea
   Interactions: entrance animation, email lookup, simulated
   "reset link" send.
   Connected pages: login.php, reset.php (via demo reset link)
   ============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  /* ---------- 1. Staggered entrance animation ---------- */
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
  const showSuccess = (msg) => {
    const el = document.querySelector(".success-box");
    el.textContent = msg;
    el.classList.add("show");
  };

  /* ---------- 3. Send reset link flow ---------- */
  document.getElementById("forgot-form").addEventListener("submit", (e) => {
    e.preventDefault();
    const email = document.getElementById("email").value.trim().toLowerCase();
    const account = window.PatealawaAccounts.getAccounts().find(
      entry => (entry.email || "").trim().toLowerCase() === email
    );

    if (!account) {
      showError("No account found with this email. Create one first.");
      return;
    }
    sessionStorage.setItem("patealawaResetIdentifier", account.identifier || account.email);
    showSuccess("Reset link sent! Opening the reset page (demo)...");
    setTimeout(() => (window.location.href = "reset.php?token=demo123"), 1500);
  });
});
