<section class="dashboard-content">
    <div class="welcome-banner">
        <div>
            <p class="store-access">Your workspace</p>
            <h2>Welcome, <?= h($user['full_name']) ?></h2>
            <p>You are signed in to the grocery shop management workspace.</p>
        </div>
        <span class="welcome-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <path d="M11 25h26l-3 15H14l-3-15Z"></path>
                <path d="M16 25c0-7 3-12 8-17 5 5 8 10 8 17M24 24V12M24 20c-4-4-7-5-10-4M24 18c3-4 6-5 9-4"></path>
            </svg>
        </span>
    </div>

    <?php if ($success !== ''): ?>
        <p class="success-alert" role="status"><?= h($success) ?></p>
    <?php endif; ?>

    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Attention required</p>
            <h2>Inventory notifications</h2>
        </div>
        <div class="notification-actions">
            <a class="text-link" href="index.php?page=reports&amp;type=low_stock">Low-stock details</a>
            <a class="text-link" href="index.php?page=reports&amp;type=expiry">Expiry details</a>
            <a class="text-link" href="index.php?page=stock">Stock management</a>
        </div>
    </div>

    <div class="overview-grid notification-counts">
        <article class="overview-card">
            <p class="overview-label">Out of stock</p>
            <h3><?= h((string) $notificationTotals['out_of_stock']) ?></h3>
        </article>
        <article class="overview-card">
            <p class="overview-label">Low stock</p>
            <h3><?= h((string) $notificationTotals['low_stock']) ?></h3>
        </article>
        <article class="overview-card">
            <p class="overview-label">Expiring within 30 days</p>
            <h3><?= h((string) $notificationTotals['expiring']) ?></h3>
        </article>
    </div>

    <?php if (count($notifications) > 0): ?>
        <div class="management-table-wrap notification-table-wrap">
            <table class="management-table">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Alert</th>
                        <th scope="col">Quantity</th>
                        <th scope="col">Reorder level</th>
                        <th scope="col">Expiry date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notifications as $notification): ?>
                        <tr>
                            <td><?= h($notification['Product_Name']) ?></td>
                            <td><?= h($notification['Alert']) ?></td>
                            <td><?= h((string) $notification['Quantity']) ?></td>
                            <td><?= h((string) $notification['Reorder_Level']) ?></td>
                            <td><?= h($notification['Expiry_Date'] !== null ? $notification['Expiry_Date'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="management-empty">No low-stock or expiry alerts right now.</p>
    <?php endif; ?>

    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Inventory</p>
            <h2>Live totals</h2>
        </div>
    </div>

    <div class="overview-grid">
        <article class="overview-card">
            <span class="overview-icon icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="m3 7 9-4 9 4-9 4-9-4Z"></path>
                    <path d="M3 7v10l9 4 9-4V7M12 11v10"></path>
                </svg>
            </span>
            <p class="overview-label">Total products</p>
            <h3><?= h((string) $totalProducts) ?></h3>
            <p class="overview-note">Products recorded in inventory</p>
        </article>

        <article class="overview-card">
            <span class="overview-icon icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M4 20V9l8-5 8 5v11h-6v-6h-4v6H4Z"></path>
                    <path d="M9 10h.01M15 10h.01"></path>
                </svg>
            </span>
            <p class="overview-label">Total suppliers</p>
            <h3><?= h((string) $totalSuppliers) ?></h3>
            <p class="overview-note">Suppliers recorded in database</p>
        </article>
    </div>

    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Account</p>
            <h2>Account status</h2>
        </div>
    </div>

    <div class="overview-grid">
        <article class="overview-card">
            <span class="overview-icon icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M12 3 5 6v5c0 4.7 2.8 8.2 7 10 4.2-1.8 7-5.3 7-10V6l-7-3Z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
            </span>
            <p class="overview-label">Account</p>
            <h3>Active</h3>
            <p class="overview-note">Your sign-in is protected.</p>
        </article>

        <article class="overview-card">
            <span class="overview-icon icon-sand" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path>
                </svg>
            </span>
            <p class="overview-label">Signed in as</p>
            <h3><?= h($user['username']) ?></h3>
            <p class="overview-note"><?= h($user['full_name']) ?></p>
        </article>

        <article class="overview-card">
            <span class="overview-icon icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M4 20V9l8-5 8 5v11h-6v-6h-4v6H4Z"></path>
                    <path d="M9 10h.01M15 10h.01"></path>
                </svg>
            </span>
            <p class="overview-label">Workspace role</p>
            <h3><?= h(ucfirst($user['role'])) ?></h3>
            <p class="overview-note">Access for Maple Street Market.</p>
        </article>
    </div>

    <aside class="dashboard-note">
        <span class="note-indicator" aria-hidden="true"></span>
        <div>
            <strong>Dashboard is ready</strong>
            <p>Purchases and sales update stock automatically, with each movement recorded in the inventory history.</p>
        </div>
    </aside>
</section>