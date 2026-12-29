<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fieldstock - Login</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body>
    <main class="login-shell">
        <section class="brand-panel" aria-label="Fieldstock introduction">
            <img class="login-hero-image" src="assets/images/login-hero.png?v=2" alt="Fieldstock. The grocery workspace. Good food. Better business. Fresh stock. Smooth checkouts.">
        </section>

        <section class="form-panel">
            <article class="login-card">
                <div class="card-heading">
                    <p class="store-access">Store team access</p>
                    <h2>Welcome back</h2>
                    <p class="card-subtitle">Sign in to the Grocery Shop Management System.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <p class="form-alert" role="alert"><?= h($error) ?></p>
                <?php endif; ?>

                <form class="login-form" action="index.php?page=login" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Enter your username" autocomplete="username" maxlength="50" required autofocus>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z"></path>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="login-button" type="submit">
                        <span>Log in</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 12h13M13 7l5 5-5 5"></path>
                        </svg>
                    </button>
                </form>

                <?php if ($canSetup): ?>
                    <p class="authorized">First time here? <a href="index.php?page=setup">Create the first admin account</a></p>
                <?php else: ?>
                    <p class="authorized">Authorized staff only · Maple Street Market</p>
                <?php endif; ?>
            </article>
        </section>
    </main>

    <script>
        const passwordInput = document.querySelector("#password");
        const passwordToggle = document.querySelector(".password-toggle");

        passwordToggle.addEventListener("click", function () {
            const showPassword = passwordInput.type === "password";
            passwordInput.type = showPassword ? "text" : "password";
            this.setAttribute("aria-pressed", String(showPassword));
            this.setAttribute("aria-label", showPassword ? "Hide password" : "Show password");
        });
    </script>
</body>
</html>