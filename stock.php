<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Inventory</p>
            <h2>Stock management</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?><p class="success-alert" role="status"><?= h($success) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= h($error) ?></p><?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="stock-adjust-heading">
            <h2 id="stock-adjust-heading">Adjust stock</h2>
            <p class="management-card-intro">IN adds units, OUT removes units, and SET changes stock to an absolute quantity.</p>
            <?php if (count($products) === 0): ?>
                <p class="management-empty">Add products before adjusting stock.</p>
            <?php else: ?>
                <form class="management-form" action="index.php?page=stock" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="management-field">
                        <label for="stock_product">Product</label>
                        <select id="stock_product" name="product_id" required>
                            <option value="">Select a product</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= h($product['Product_ID']) ?>"><?= h($product['Product_Name']) ?> · stock <?= h($product['Quantity']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="management-field">
                        <label for="adjustment_type">Adjustment type</label>
                        <select id="adjustment_type" name="adjustment_type" required>
                            <option value="IN">IN — add stock</option>
                            <option value="OUT">OUT — remove stock</option>
                            <option value="SET">SET — absolute stock count</option>
                        </select>
                    </div>
                    <div class="management-field">
                        <label for="stock_quantity">Quantity</label>
                        <input type="number" id="stock_quantity" name="quantity" min="0" max="2147483647" step="1" required>
                    </div>
                    <div class="management-field">
                        <label for="stock_description">Description <span>(optional)</span></label>
                        <textarea id="stock_description" name="description" maxlength="200" rows="3"></textarea>
                    </div>
                    <button class="login-button management-submit" type="submit">Save adjustment</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="management-card" aria-labelledby="stock-levels-heading">
            <h2 id="stock-levels-heading">Current stock</h2>
            <form class="management-form" action="index.php" method="get">
                <input type="hidden" name="page" value="stock">
                <div class="management-field">
                    <label for="stock_search">Search products</label>
                    <input type="search" id="stock_search" name="q" value="<?= h($term) ?>">
                </div>
                <button class="login-button management-submit" type="submit">Search</button>
            </form>
            <?php if (count($products) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead><tr><th>Product</th><th>Price</th><th>On hand</th><th>Reorder at</th></tr></thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= h($product['Product_Name']) ?></td>
                                    <td><?= h(number_format((float) $product['Unit_Price'], 2)) ?></td>
                                    <td><span class="<?= (int) $product['Quantity'] <= (int) $product['Reorder_Level'] ? 'low-stock-value' : '' ?>"><?= h($product['Quantity']) ?></span></td>
                                    <td><?= h($product['Reorder_Level']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No products match this search.</p>
            <?php endif; ?>
        </section>
    </div>

    <section class="management-card" aria-labelledby="stock-history-heading">
        <h2 id="stock-history-heading">Recent stock transactions</h2>
        <?php if (count($transactions) > 0): ?>
            <div class="management-table-wrap">
                <table class="management-table">
                    <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity / delta</th><th>Description</th><th>User</th></tr></thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td><?= h($transaction['Transaction_Date']) ?></td>
                                <td><?= h($transaction['Product_Name']) ?> (<?= h($transaction['Product_ID']) ?>)</td>
                                <td><?= h($transaction['Transaction_Type']) ?></td>
                                <td><?= h($transaction['Quantity']) ?></td>
                                <td><?= h($transaction['Description'] !== null ? $transaction['Description'] : '-') ?></td>
                                <td><?= h($transaction['Full_Name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="management-empty">No stock transactions have been recorded yet.</p>
        <?php endif; ?>
    </section>
</section>
