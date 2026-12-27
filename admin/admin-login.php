<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Login — PaTealawa</title>
    <link rel="stylesheet" href="../asset/image/css/login.css">
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/admin-login.js" defer></script>
</head>
<body data-page="admin-login">
    <header class="page-header">
        <img src="../asset/image/logo-transparent.png" alt="PaTealawa Milk Tea logo" class="logo">
        <div>
            <h1>Administrator Login</h1>
            <p class="subtitle">Sign in with an administrator account</p>
        </div>
    </header>
    <main class="page-main">
        <section class="login-content">
            <form id="admin-login-form" class="auth-form" novalidate>
                <div class="error-box" role="alert"></div>
                <div class="success-box" role="status"></div>
                <div class="field">
                    <label for="username">Username</label>
                    <input class="input" id="username" name="username" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-ink">LOG IN TO ADMIN</button>
            </form>
            <p class="bottom-text"><a href="../users/index.php">Back to store</a></p>
        </section>
    </main>
    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
