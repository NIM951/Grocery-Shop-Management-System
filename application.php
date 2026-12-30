<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> - Fieldstock</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="dashboard-page">
    <div class="app-shell">
        <aside class="app-sidebar">
            <a class="app-brand" href="index.php?page=dashboard">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 16c5-1 8-4 10-9 3 5 2 9-2 12-3 2-6 1-8-3Z"></path>
                        <path d="M8 17c2-3 4-6 7-10"></path>
                    </svg>
                </span>
                <span>Fieldstock</span>
            </a>

            <p class="sidebar-label">Workspace</p>
            <nav aria-label="Main navigation">
                <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard" <?= $activePage === 'dashboard' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3.5" y="3.5" width="7" height="7" rx="1"></rect>
                        <rect x="13.5" y="3.5" width="7" height="7" rx="1"></rect>
                        <rect x="3.5" y="13.5" width="7" height="7" rx="1"></rect>
                        <rect x="13.5" y="13.5" width="7" height="7" rx="1"></rect>
                    </svg>
                    Dashboard
                </a>
                <a class="nav-link <?= $activePage === 'categories' ? 'active' : '' ?>" href="index.php?page=categories" <?= $activePage === 'categories' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 5h16v14H4z"></path>
                        <path d="M8 9h8M8 13h8M8 17h4"></path>
                    </svg>
                    Categories
                </a>
                <a class="nav-link <?= $activePage === 'products' ? 'active' : '' ?>" href="index.php?page=products" <?= $activePage === 'products' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 7 12 3l9 4-9 4-9-4Z"></path>
                        <path d="M3 7v10l9 4 9-4V7M12 11v10"></path>
                    </svg>
                    Products
                </a>
            </nav>

            <div class="sidebar-bottom">
                <p class="sidebar-store">Maple Street Market</p>
                <span>Grocery workspace</span>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="dashboard-topbar">
                <div>
                    <p class="topbar-kicker">Grocery workspace</p>
                    <h1><?= h($title) ?></h1>
                </div>
                <div class="account-menu">
                    <div class="account-details">
                        <strong><?= h($user['full_name']) ?></strong>
                        <span><?= h(ucfirst($user['role'])) ?></span>
                    </div>
                    <span class="account-avatar" aria-hidden="true"><?= h(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
                    <form action="index.php?action=logout" method="post">
                        <input type="hidden" name="_csrf_token" value="<?= h(csrf_token()) ?>">
                        <button class="logout-button" type="submit">Log out</button>
                    </form>
                </div>
            </header>

            <?= $content ?>
        </main>
    </div>
</body>
</html>