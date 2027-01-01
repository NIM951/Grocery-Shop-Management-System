<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Inventory setup</p>
            <h2>Manage categories</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <p class="success-alert" role="status"><?= h($success) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="form-alert" role="alert"><?= h($error) ?></p>
    <?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="add-category-heading">
            <h2 id="add-category-heading"><?= $editingCategory ? 'Edit category' : 'Add new category' ?></h2>
            <p class="management-card-intro">
                <?= $editingCategory ? 'Update category details and status.' : 'Create a category for organizing your products.' ?>
            </p>

            <form class="management-form" action="index.php?page=categories" method="post">
                <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="category_action" value="<?= $editingCategory ? 'edit' : 'create' ?>">
                <?php if ($editingCategory): ?>
                    <input type="hidden" name="category_id" value="<?= h($editingCategory['Category_ID']) ?>">
                <?php endif; ?>

                <div class="management-field">
                    <label for="category_name">Category name</label>
                    <input type="text" id="category_name" name="category_name" maxlength="100" value="<?= h($editingCategory ? $editingCategory['Category_Name'] : '') ?>" required>
                </div>

                <div class="management-field">
                    <label for="description">Description <span>(optional)</span></label>
                    <textarea id="description" name="description" maxlength="200" rows="4"><?= h($editingCategory && $editingCategory['Description'] !== null ? $editingCategory['Description'] : '') ?></textarea>
                </div>

                <?php if ($editingCategory): ?>
                    <div class="management-field">
                        <label for="category_status">Status</label>
                        <select id="category_status" name="status" required>
                            <option value="Active" <?= $editingCategory['Status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= $editingCategory['Status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                <?php endif; ?>

                <button class="login-button management-submit" type="submit"><?= $editingCategory ? 'Save changes' : 'Add category' ?></button>
                <?php if ($editingCategory): ?>
                    <a class="text-link" href="index.php?page=categories">Cancel editing</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="management-card" aria-labelledby="category-list-heading">
            <h2 id="category-list-heading">Saved categories</h2>
            <p class="management-card-intro"><?= count($categories) ?> categories in the database.</p>

            <?php if (count($categories) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead>
                            <tr>
                                <th scope="col">Category</th>
                                <th scope="col">Products</th>
                                <th scope="col">Description</th>
                                <th scope="col">Status</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><?= h($category['Category_Name']) ?></td>
                                    <td>
                                        <?php if (!empty($productsByCategory[$category['Category_ID']])): ?>
                                            <ul class="category-product-list">
                                                <?php foreach ($productsByCategory[$category['Category_ID']] as $productName): ?>
                                                    <li><?= h($productName) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= h($category['Description'] !== null && $category['Description'] !== '' ? $category['Description'] : '-') ?></td>
                                    <td><?= h($category['Status'] !== null && $category['Status'] !== '' ? $category['Status'] : '-') ?></td>
                                    <td>
                                        <a class="text-link" href="index.php?page=categories&amp;edit=<?= rawurlencode($category['Category_ID']) ?>">Edit</a>
                                        <?php if ($category['Status'] === 'Active'): ?>
                                            <a class="text-link" href="index.php?page=products&amp;new_category_id=<?= rawurlencode($category['Category_ID']) ?>#product-form">Add product</a>
                                        <?php endif; ?>
                                        <form action="index.php?page=categories" method="post" onsubmit="return confirm('Delete this category? Categories assigned to products cannot be deleted.');">
                                            <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="category_action" value="delete">
                                            <input type="hidden" name="category_id" value="<?= h($category['Category_ID']) ?>">
                                            <button class="text-link" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No categories have been added yet.</p>
            <?php endif; ?>
        </section>
    </div>
</section>
