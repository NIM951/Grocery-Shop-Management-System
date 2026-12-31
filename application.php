<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> - Fieldstock</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/transactions.js" defer></script>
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
                <a class="nav-link <?= $activePage === 'products' ? 'active' : '' ?>" href="index.php?page=products" <?= $activePage === 'products' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 7 12 3l9 4-9 4-9-4Z"></path>
                        <path d="M3 7v10l9 4 9-4V7M12 11v10"></path>
                    </svg>
                    Products
                </a>
                <a class="nav-link <?= $activePage === 'categories' ? 'active' : '' ?>" href="index.php?page=categories" <?= $activePage === 'categories' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 5h16v14H4z"></path>
                        <path d="M8 9h8M8 13h8M8 17h4"></path>
                    </svg>
                    Categories
                </a>
                <a class="nav-link <?= $activePage === 'suppliers' ? 'active' : '' ?>" href="index.php?page=suppliers" <?= $activePage === 'suppliers' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M9 10h.01M15 10h.01"></path>
                    </svg>
                    Suppliers
                </a>
                <a class="nav-link <?= $activePage === 'purchases' ? 'active' : '' ?>" href="index.php?page=purchases" <?= $activePage === 'purchases' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 4h16v16H4z"></path>
                        <path d="M8 8h8M8 12h8M8 16h5"></path>
                    </svg>
                    Purchases
                </a>
                <a class="nav-link <?= $activePage === 'sales' ? 'active' : '' ?>" href="index.php?page=sales" <?= $activePage === 'sales' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 1.9-1.4L22 9H6"></path>
                        <circle cx="10" cy="20" r="1"></circle>
                        <circle cx="18" cy="20" r="1"></circle>
                    </svg>
                    Sales
                </a>
                <a class="nav-link <?= $activePage === 'payments' ? 'active' : '' ?>" href="index.php?page=payments" <?= $activePage === 'payments' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="2.5" y="5" width="19" height="14" rx="2"></rect>
                        <path d="M3 9h18M7 15h4"></path>
                    </svg>
                    Payments
                </a>
                <a class="nav-link <?= $activePage === 'stock' ? 'active' : '' ?>" href="index.php?page=stock" <?= $activePage === 'stock' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m3 7 9-4 9 4-9 4-9-4Z"></path>
                        <path d="M3 7v10l9 4 9-4V7M12 11v10"></path>
                    </svg>
                    Stock Management
                </a>
                <a class="nav-link <?= $activePage === 'reports' ? 'active' : '' ?>" href="index.php?page=reports" <?= $activePage === 'reports' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 20V4M4 20h17"></path>
                        <path d="M8 16v-5M13 16V7M18 16v-8"></path>
                    </svg>
                    Reports
                </a>
                <?php if (isset($user['role']) && $user['role'] === 'Admin'): ?>
                    <a class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>" href="index.php?page=users" <?= $activePage === 'users' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="9" cy="8" r="3.5"></circle>
                            <path d="M2.5 20a6.5 6.5 0 0 1 13 0M17 8h5M19.5 5.5v5"></path>
                        </svg>
                        Users
                    </a>
                <?php endif; ?>
            </nav>

            <form class="sidebar-logout-form" action="index.php?action=logout" method="post">
                <input type="hidden" name="_csrf_token" value="<?= h(csrf_token()) ?>">
                <button class="nav-link sidebar-logout-button" type="submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M10 4H4v16h16v-6M14 4h6v6M20 4l-9 9"></path>
                    </svg>
                    Logout
                </button>
            </form>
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