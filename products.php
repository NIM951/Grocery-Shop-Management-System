<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Inventory</p>
            <h2>Manage products</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <p class="success-alert" role="status"><?= h($success) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="form-alert" role="alert"><?= h($error) ?></p>
    <?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="add-product-heading">
            <h2 id="add-product-heading">Add new product</h2>
            <p class="management-card-intro">Enter the required product details.</p>

            <?php if (!$canAddProduct): ?>
                <p class="form-alert" role="alert">
                    Add at least one active category and one supplier before creating a product.
                </p>
            <?php endif; ?>

            <form class="management-form" action="index.php?page=products" method="post">
                <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">

                <div class="management-field">
                    <label for="product_name">Product name</label>
                    <input type="text" id="product_name" name="product_name" maxlength="100" required>
                </div>

                <div class="management-field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= h($category['Category_ID']) ?>"><?= h($category['Category_Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="management-field">
                    <label for="supplier_id">Supplier</label>
                    <select id="supplier_id" name="supplier_id" required>
                        <option value="">Select a supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= h($supplier['Supplier_ID']) ?>"><?= h($supplier['Supplier_Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="management-field">
                    <label for="unit_price">Price</label>
                    <input type="number" id="unit_price" name="unit_price" min="0.01" max="99999999.99" step="0.01" required>
                </div>

                <div class="management-field">
                    <label for="quantity">Quantity</label>
                    <input type="number" id="quantity" name="quantity" min="0" max="2147483647" step="1" required>
                </div>

                <button class="login-button management-submit" type="submit" <?= $canAddProduct ? '' : 'disabled' ?>>
                    Add product
                </button>
            </form>
        </section>

        <section class="management-card" aria-labelledby="product-list-heading">
            <h2 id="product-list-heading">Saved products</h2>
            <p class="management-card-intro"><?= count($products) ?> products in the database.</p>

            <?php if (count($products) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col">Category</th>
                                <th scope="col">Supplier</th>
                                <th scope="col">Price</th>
                                <th scope="col">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= h($product['Product_Name']) ?></td>
                                    <td><?= h($product['Category_Name'] !== null ? $product['Category_Name'] : '-') ?></td>
                                    <td><?= h($product['Supplier_Name'] !== null ? $product['Supplier_Name'] : '-') ?></td>
                                    <td><?= h(number_format((float) $product['Unit_Price'], 2)) ?></td>
                                    <td><?= h((string) $product['Quantity']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No products have been added yet.</p>
            <?php endif; ?>
        </section>
    </div>
</section>