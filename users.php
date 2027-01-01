<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Administration</p>
            <h2>Manage users</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <p class="success-alert" role="status"><?= h($success) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="form-alert" role="alert"><?= h($error) ?></p>
    <?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="user-form-heading">
            <h2 id="user-form-heading"><?= $editingUser ? 'Edit user' : 'Add new user' ?></h2>
            <p class="management-card-intro">
                <?= $editingUser ? 'Update account details. Leave the password blank to keep it unchanged.' : 'Create an account for a team member.' ?>
            </p>

            <?php if ($editingUser): ?>
                <form class="management-form" action="index.php?page=users" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="user_action" value="edit">
                    <input type="hidden" name="user_id" value="<?= h($editingUser['User_ID']) ?>">

                    <div class="management-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" value="<?= h($editingUser['Username']) ?>" required>
                    </div>

                    <div class="management-field">
                        <label for="full_name">Full name</label>
                        <input type="text" id="full_name" name="full_name" maxlength="100" value="<?= h($editingUser['Full_Name']) ?>" required>
                    </div>

                    <div class="management-field">
                        <label for="email">Email <span>(optional)</span></label>
                        <input type="email" id="email" name="email" maxlength="100" value="<?= h($editingUser['Email'] !== null ? $editingUser['Email'] : '') ?>">
                    </div>

                    <div class="management-field">
                        <label for="contact_number">Contact number <span>(optional)</span></label>
                        <input type="text" id="contact_number" name="contact_number" maxlength="15" value="<?= h($editingUser['Contact_Number'] !== null ? $editingUser['Contact_Number'] : '') ?>">
                    </div>

                    <div class="management-field">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <?php foreach (array('Admin', 'Manager', 'Cashier') as $role): ?>
                                <option value="<?= h($role) ?>" <?= $editingUser['Role'] === $role ? 'selected' : '' ?>><?= h($role) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="management-field">
                        <label for="password">New password <span>(optional)</span></label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" minlength="12" maxlength="72" autocomplete="new-password">
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z"></path>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="login-button management-submit" type="submit">Save changes</button>
                    <a href="index.php?page=users">Cancel editing</a>
                </form>
            <?php else: ?>
                <form class="management-form" action="index.php?page=users" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="user_action" value="create">

                    <div class="management-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" required>
                    </div>

                    <div class="management-field">
                        <label for="full_name">Full name</label>
                        <input type="text" id="full_name" name="full_name" maxlength="100" required>
                    </div>

                    <div class="management-field">
                        <label for="email">Email <span>(optional)</span></label>
                        <input type="email" id="email" name="email" maxlength="100">
                    </div>

                    <div class="management-field">
                        <label for="contact_number">Contact number <span>(optional)</span></label>
                        <input type="text" id="contact_number" name="contact_number" maxlength="15">
                    </div>

                    <div class="management-field">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">Choose a role</option>
                            <option value="Admin">Admin</option>
                            <option value="Manager">Manager</option>
                            <option value="Cashier">Cashier</option>
                        </select>
                    </div>

                    <div class="management-field">
                        <label for="password">Password</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z"></path>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="login-button management-submit" type="submit">Add user</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="management-card" aria-labelledby="user-list-heading">
            <h2 id="user-list-heading">Saved users</h2>
            <p class="management-card-intro"><?= count($users) ?> users found.</p>

            <form class="management-form" action="index.php" method="get">
                <input type="hidden" name="page" value="users">
                <div class="management-field">
                    <label for="user-search">Search users</label>
                    <input type="search" id="user-search" name="q" maxlength="100" value="<?= h($search) ?>" placeholder="Name, username, role, email...">
                </div>
                <button class="login-button management-submit" type="submit">Search</button>
            </form>

            <?php if (count($users) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead>
                            <tr>
                                <th scope="col">User</th>
                                <th scope="col">Contact</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $listedUser): ?>
                                <tr>
                                    <td>
                                        <strong><?= h($listedUser['Full_Name']) ?></strong><br>
                                        <?= h($listedUser['Username']) ?>
                                    </td>
                                    <td>
                                        <?= h($listedUser['Email'] !== null && $listedUser['Email'] !== '' ? $listedUser['Email'] : '-') ?><br>
                                        <?= h($listedUser['Contact_Number'] !== null && $listedUser['Contact_Number'] !== '' ? $listedUser['Contact_Number'] : '-') ?>
                                    </td>
                                    <td><?= h($listedUser['Role']) ?></td>
                                    <td><?= h($listedUser['Status']) ?></td>
                                    <td>
                                        <a href="index.php?page=users&amp;edit=<?= rawurlencode($listedUser['User_ID']) ?>">Edit</a>
                                        <form action="index.php?page=users" method="post" onsubmit="return confirm('Delete this user? Users with transaction history cannot be deleted.');">
                                            <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="user_action" value="status">
                                            <input type="hidden" name="user_id" value="<?= h($listedUser['User_ID']) ?>">
                                            <input type="hidden" name="status" value="<?= $listedUser['Status'] === 'Active' ? 'Inactive' : 'Active' ?>">
                                            <button type="submit">
                                                <?= $listedUser['Status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form action="index.php?page=users" method="post">
                                            <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="user_action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= h($listedUser['User_ID']) ?>">
                                            <button type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No users match this search.</p>
            <?php endif; ?>
        </section>
    </div>
</section>

<script>
    document.querySelectorAll(".password-toggle").forEach(function (passwordToggle) {
        const passwordInput = passwordToggle.closest(".password-wrap").querySelector("input");

        passwordToggle.addEventListener("click", function () {
            const showPassword = passwordInput.type === "password";
            passwordInput.type = showPassword ? "text" : "password";
            this.setAttribute("aria-pressed", String(showPassword));
            this.setAttribute("aria-label", showPassword ? "Hide password" : "Show password");
        });
    });
</script>
