<?php require_once __DIR__ . '/_guard.php'; ?>
<!DOCTYPE html>
<html lang="en">
  
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reset Your Password — Patealawa Milk Tea</title>
  <link rel="stylesheet" href="../asset/image/css/reset.css" />
  <script src="../asset/image/js/accounts.js" defer></script>
</head>
<body data-page="reset">

  <header class="page-header centered">
    <img src="../asset/image/logo-transparent.png" alt="Patealawa Milk Tea logo" class="logo" />
    <h1>Reset Your Password</h1>
  </header>

  <main class="page-main">
    <!-- Back arrow to forgot password -->
    <a class="back-btn" href="forgot.php" aria-label="Go back">
      <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
    </a>

    <form id="reset-form" class="auth-form" novalidate>
      <div class="error-box"></div>

      
      <div class="field">
        <label for="new-password">Create New Password</label>
        <div class="input-wrap">
          <input class="input" id="new-password" type="password" placeholder="Enter your new password" required />
          <button type="button" class="eye-btn" aria-label="Show / hide password">
            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <div class="field">
        <label for="confirm">Confirm New Password</label>
        <div class="input-wrap">
          <input class="input" id="confirm" type="password" placeholder="Confirm your new password" required />
          <button type="button" class="eye-btn" aria-label="Show / hide password">
            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-ink">RESET PASSWORD</button>
    </form>
  </main>

  <script src="../asset/image/js/reset.js" defer></script>
    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
