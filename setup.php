<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set up Fieldstock</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="login-shell">
        <section class="brand-panel" aria-label="Fieldstock introduction">
            <header class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 16c5-1 8-4 10-9 3 5 2 9-2 12-3 2-6 1-8-3Z"></path>
                        <path d="M8 17c2-3 4-6 7-10"></path>
                    </svg>
                </span>
                <span>Fieldstock</span>
            </header>
            <div class="brand-copy">
                <p class="eyebrow">The grocery workspace</p>
                <h1>Good food.<br>Better business.</h1>
            </div>
            <img class="produce-illustration" src="assets/images/vegetable.svg" alt="">
            <footer class="panel-footer">
                <span>Fresh stock. Smooth checkouts.</span>
                <span>Fieldstock / Est. 2026</span>
            </footer>
        </section>

        <section class="form-panel">
            <article class="login-card setup-card">
                <div class="card-heading">
                    <p class="store-access">One-time setup</p>
                    <h2>Create your admin account</h2>
                    <p class="card-subtitle">This setup closes automatically after the first account is created.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <p class="form-alert" role="alert"><?= h($error) ?></p>
                <?php endif; ?>

                <form class="login-form" action="index.php?page=setup" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="field">
                        <label for="full_name">Full name</label>
                        <input type="text" id="full_name" name="full_name" placeholder="Enter your name" autocomplete="name" maxlength="100" required autofocus>
                    </div>

                    <div class="field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Choose a username" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required>
                    </div>

                    <div class="field">
                        <label for="password">Password <span class="label-hint">(12 characters or more)</span></label>
                        <input type="password" id="password" name="password" placeholder="Create a strong password" autocomplete="new-password" minlength="12" maxlength="72" required>
                    </div>

                    <button class="login-button" type="submit">
                        <span>Create admin account</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 12h13M13 7l5 5-5 5"></path>
                        </svg>
                    </button>
                </form>

                <p class="authorized"><a href="index.php">Back to login</a></p>
            </article>
        </section>
    </main>
</body>
</html>