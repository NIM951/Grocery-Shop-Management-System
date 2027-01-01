<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Operations</p>
            <h2>Manage suppliers</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <p class="success-alert" role="status"><?= h($success) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="form-alert" role="alert"><?= h($error) ?></p>
    <?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="supplier-form-heading">
            <h2 id="supplier-form-heading"><?= $editingSupplier ? 'Edit supplier' : 'Add new supplier' ?></h2>
            <p class="management-card-intro">
                <?= $editingSupplier ? 'Update supplier contact details.' : 'Save a supplier and its contact information.' ?>
            </p>

            <form class="management-form" action="index.php?page=suppliers" method="post">
                <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="supplier_action" value="<?= $editingSupplier ? 'edit' : 'create' ?>">
                <?php if ($editingSupplier): ?>
                    <input type="hidden" name="supplier_id" value="<?= h($editingSupplier['Supplier_ID']) ?>">
                <?php endif; ?>

                <div class="management-field">
                    <label for="supplier_name">Supplier name</label>
                    <input type="text" id="supplier_name" name="supplier_name" maxlength="100" value="<?= h($editingSupplier ? $editingSupplier['Supplier_Name'] : '') ?>" required>
                </div>

                <div class="management-field">
                    <label for="contact_number">Contact number <span>(optional)</span></label>
                    <input type="text" id="contact_number" name="contact_number" maxlength="15" value="<?= h($editingSupplier && $editingSupplier['Contact_Number'] !== null ? $editingSupplier['Contact_Number'] : '') ?>">
                </div>

                <div class="management-field">
                    <label for="email">Email <span>(optional)</span></label>
                    <input type="email" id="email" name="email" maxlength="100" value="<?= h($editingSupplier && $editingSupplier['Email'] !== null ? $editingSupplier['Email'] : '') ?>">
                </div>

                <div class="management-field">
                    <label for="address">Address <span>(optional)</span></label>
                    <textarea id="address" name="address" maxlength="200" rows="3"><?= h($editingSupplier && $editingSupplier['Address'] !== null ? $editingSupplier['Address'] : '') ?></textarea>
                </div>

                <button class="login-button management-submit" type="submit"><?= $editingSupplier ? 'Save changes' : 'Add supplier' ?></button>
                <?php if ($editingSupplier): ?>
                    <a class="text-link" href="index.php?page=suppliers">Cancel editing</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="management-card" aria-labelledby="supplier-list-heading">
            <h2 id="supplier-list-heading">Saved suppliers</h2>
            <p class="management-card-intro"><?= count($suppliers) ?> suppliers found.</p>

            <form class="management-form" action="index.php" method="get">
                <input type="hidden" name="page" value="suppliers">
                <div class="management-field">
                    <label for="supplier-search">Search suppliers</label>
                    <input type="search" id="supplier-search" name="q" maxlength="100" value="<?= h($search) ?>" placeholder="Name, contact, email, address...">
                </div>
                <button class="login-button management-submit" type="submit">Search</button>
            </form>

            <?php if (count($suppliers) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead>
                            <tr>
                                <th scope="col">Supplier</th>
                                <th scope="col">Contact</th>
                                <th scope="col">Products</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers as $supplier): ?>
                                <tr>
                                    <td>
                                        <strong><?= h($supplier['Supplier_Name']) ?></strong><br>
                                        <?= h($supplier['Supplier_ID']) ?><br>
                                        <?= h($supplier['Address'] !== null && $supplier['Address'] !== '' ? $supplier['Address'] : '-') ?>
                                    </td>
                                    <td>
                                        <?= h($supplier['Contact_Number'] !== null && $supplier['Contact_Number'] !== '' ? $supplier['Contact_Number'] : '-') ?><br>
                                        <?= h($supplier['Email'] !== null && $supplier['Email'] !== '' ? $supplier['Email'] : '-') ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($productsBySupplier[$supplier['Supplier_ID']])): ?>
                                            <ul class="category-product-list">
                                                <?php foreach ($productsBySupplier[$supplier['Supplier_ID']] as $product): ?>
                                                    <li><?= h($product['Product_Name']) ?> (<span class="<?= (int) $product['Quantity'] <= (int) $product['Reorder_Level'] ? 'low-stock-value' : '' ?>"><?= h($product['Quantity']) ?></span>)</li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            No products
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="text-link" href="index.php?page=suppliers&amp;edit=<?= rawurlencode($supplier['Supplier_ID']) ?>">Edit</a>
                                        <form action="index.php?page=suppliers" method="post" onsubmit="return confirm('Delete this supplier? Suppliers with linked products or purchases cannot be deleted.');">
                                            <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="supplier_action" value="delete">
                                            <input type="hidden" name="supplier_id" value="<?= h($supplier['Supplier_ID']) ?>">
                                            <button class="text-link" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No suppliers match this search.</p>
            <?php endif; ?>
        </section>
    </div>
</section>
