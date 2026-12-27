<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Forgot Password — Patealawa Milk Tea</title>
  <link rel="stylesheet" href="../asset/image/css/forgot.css" />
  <script src="../asset/image/js/accounts.js" defer></script>
</head>
<body data-page="forgot">

  <!-- Header: logo + centered title -->
  <header class="page-header centered">
    <img src="../asset/image/logo-transparent.png" alt="Patealawa Milk Tea logo" class="logo" />
    <h1>Forgot Password</h1>
  </header>

  <main class="page-main">
    <!-- Back arrow to login -->
    <a class="back-btn" href="login.php" aria-label="Go back to login">
      <svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
    </a>

    <form id="forgot-form" class="auth-form" novalidate>
      <div class="error-box"></div>
      <div class="success-box"></div>

      <p style="font-size:14px; opacity:.75;">Enter your email address and we'll send you a link to reset your password.</p>

      <div class="field">
        <label for="email">Email Address</label>
        <input class="input" id="email" type="email" placeholder="Enter your email address" required />
      </div>

      <button type="submit" class="btn btn-ink">SEND RESET LINK</button>
    </form>

    <p class="bottom-text">Remembered it? <a href="login.php">Back to login</a></p>
  </main>

  <script src="../asset/image/js/forgot.js" defer></script>
    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
