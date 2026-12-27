<!DOCTYPE html>
<html lang="en">
    
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Account — Patealawa Milk Tea</title>
  <link rel="stylesheet" href="../asset/image/css/register.css" />
    <script src="../asset/image/js/accounts.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
</head>
<body data-page="register">

  <header class="page-header">
    <img src="../asset/image/logo-transparent.png" alt="Patealawa Milk Tea logo" class="logo" />
    <div>
      <h1>Create Account</h1>
      <p class="subtitle">Patealawa and Enjoy your Snacks</p>
    </div>
  </header>

  
<main class="page-main">
    <section class="register-content">

        <a class="back-btn" href="login.php" aria-label="Go back to login">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5"/>
                <path d="M12 19l-7-7 7-7"/>
            </svg>
        </a>

        <form id="register-form" class="auth-form" novalidate>
            <div class="error-box" role="alert"></div>
            <div class="success-box" role="status"></div>

            <div class="field">
                <label for="username">Username</label>
                <input class="input" id="username" type="text"
                       placeholder="Enter your Username" required>
            </div>

            <div class="field">
                  <label for="identifier">Email or Phone Number</label>
                  <input class="input" id="identifier" type="text"
                      autocomplete="username" placeholder="Enter your email or phone number" required>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input class="input" id="password" type="password"
                           placeholder="Enter your password" required>
                    <button type="button" class="eye-btn"
                            aria-label="Show password" aria-pressed="false">
                        <svg class="icon-hide" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                        <svg class="icon-show" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="field">
                <label for="confirm">Confirm Password</label>
                <div class="input-wrap">
                    <input class="input" id="confirm" type="password"
                           placeholder="Confirm your password" required>
                    <button type="button" class="eye-btn"
                            aria-label="Show password" aria-pressed="false">
                        <svg class="icon-hide" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                        <svg class="icon-show" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <label class="terms">
                <input type="checkbox" id="terms">
                <span>
                    I agree to the
                    <a href="#">Terms and Conditions</a> and
                    <a href="#">Privacy Policy</a>
                </span>
            </label>

            <button type="submit" class="btn btn-brown">SIGN UP →</button>
        </form>

        <p class="bottom-text">
            Already have an account?
            <a href="login.php">Log in</a>
        </p>

    </section>
</main>

<script src="../asset/image/js/register.js" defer></script>
    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
