
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Log In — Patealawa Milk Tea</title>
    <link rel="stylesheet" href="../asset/image/css/login.css">
    <script src="../asset/image/js/accounts.js" defer></script>
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/login.js" defer></script>
</head>

<body data-page="login">

    <header class="page-header">
        <img src="../asset/image/logo-transparent.png"
             alt="Patealawa Milk Tea logo"
             class="logo">

        <div>
            <h1>Log In</h1>
            <p class="subtitle">Patealawa and Enjoy your Snacks</p>
        </div>
    </header>

    <main class="page-main">

        <section class="login-content">

            <form id="login-form" class="auth-form" novalidate>

                <div class="error-box" role="alert"></div>
                <div class="success-box" role="status"></div>

                <div class="field">
                    <label for="email">Email or Phone Number</label>
                    <input
                        class="input"
                        id="email"
                        type="text"
                        placeholder="Enter your email or phone number"
                        autocomplete="username"
                        required>
                </div>

                <div class="field">
                    <div class="field-between">
                        <label for="password">Password</label>
                        <a class="forgot-link" href="forgot.php">
                            Forgot password?
                        </a>
                    </div>

                    <div class="input-wrap">
                        <input
                            class="input"
                            id="password"
                            type="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="eye-btn"
                            aria-label="Show password"
                            aria-pressed="false">

                            <svg class="icon-hide"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>

                            <svg class="icon-show"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-ink">
                    LOG IN 
                </button>

            </form>

            <p class="bottom-text">
                Don't have an account?
                <a href="register.php">Sign up</a>
            </p>

        </section>

    </main>

    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
