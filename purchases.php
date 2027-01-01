<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Operations</p>
            <h2>Purchases</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?><p class="success-alert" role="status"><?= h($success) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= h($error) ?></p><?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="purchase-create-heading">
            <h2 id="purchase-create-heading">Record a purchase</h2>
            <p class="management-card-intro">Purchase lines increase available stock.</p>
            <?php if (count($suppliers) === 0 || count($products) === 0): ?>
                <p class="form-alert" role="alert">Add a supplier and at least one product before recording a purchase.</p>
            <?php else: ?>
                <form class="management-form" action="index.php?page=purchases" method="post" data-transaction-form>
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="management-field">
                        <label for="purchase_supplier">Supplier</label>
                        <select id="purchase_supplier" name="supplier_id" required>
                            <option value="">Select a supplier</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= h($supplier['Supplier_ID']) ?>"><?= h($supplier['Supplier_Name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <fieldset class="management-field transaction-line" data-transaction-line>
                            <legend>Product line <?= $i + 1 ?></legend>
                            <label for="purchase_product_<?= $i ?>">Product</label>
                            <select id="purchase_product_<?= $i ?>" name="product_id[]">
                                <option value="">Select a product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= h($product['Product_ID']) ?>"><?= h($product['Product_Name']) ?> (stock: <?= h($product['Quantity']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <label for="purchase_quantity_<?= $i ?>">Quantity</label>
                            <input type="number" id="purchase_quantity_<?= $i ?>" name="quantity[]" min="1" max="2147483647" step="1" data-line-quantity>
                            <label for="purchase_price_<?= $i ?>">Unit cost</label>
                            <input type="number" id="purchase_price_<?= $i ?>" name="unit_price[]" min="0.01" max="99999999.99" step="0.01" data-line-price>
                            <p class="transaction-line-total">Subtotal: <output data-line-subtotal>0.00</output></p>
                        </fieldset>
                    <?php endfor; ?>
                    <p class="transaction-total">Purchase total: <output data-transaction-total aria-live="polite">0.00</output></p>
                    <button class="login-button management-submit" type="submit">Save purchase</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="management-card" aria-labelledby="purchase-history-heading">
            <h2 id="purchase-history-heading">Purchase history</h2>
            <form class="management-form" action="index.php" method="get">
                <input type="hidden" name="page" value="purchases">
                <div class="management-field">
                    <label for="purchase_search">Search purchases or suppliers</label>
                    <input type="search" id="purchase_search" name="q" value="<?= h($term) ?>">
                </div>
                <button class="login-button management-submit" type="submit">Search</button>
            </form>
            <?php if (count($purchases) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead><tr><th>Purchase</th><th>Date</th><th>Supplier</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($purchases as $purchase): ?>
                                <tr>
                                    <td><a href="index.php?page=purchases&amp;id=<?= rawurlencode($purchase['Purchase_ID']) ?>"><?= h($purchase['Purchase_ID']) ?></a></td>
                                    <td><?= h($purchase['Purchase_Date']) ?></td>
                                    <td><?= h($purchase['Supplier_Name'] !== null ? $purchase['Supplier_Name'] : '-') ?></td>
                                    <td><?= h(number_format((float) $purchase['Total_Amount'], 2)) ?></td>
                                    <td><?= h(number_format((float) $purchase['Paid_Amount'], 2)) ?></td>
                                    <td><?= h($purchase['Purchase_Status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No purchases match this search.</p>
            <?php endif; ?>
        </section>
    </div>

    <?php if ($detail !== null): ?>
        <section class="management-card" aria-labelledby="purchase-detail-heading">
            <h2 id="purchase-detail-heading">Purchase <?= h($detail['Purchase_ID']) ?></h2>
            <p class="management-card-intro">
                <?= h($detail['Purchase_Date']) ?> · <?= h($detail['Supplier_Name'] !== null ? $detail['Supplier_Name'] : 'Supplier unavailable') ?>
                · <?= h($detail['Purchase_Status']) ?> · Total <?= h(number_format((float) $detail['Total_Amount'], 2)) ?>
            </p>
            <div class="management-table-wrap">
                <table class="management-table">
                    <thead><tr><th>Product</th><th>Quantity</th><th>Unit cost</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($detailLines as $line): ?>
                            <tr>
                                <td><?= h($line['Product_Name'] !== null ? $line['Product_Name'] : $line['Product_ID']) ?></td>
                                <td><?= h($line['Quantity']) ?></td>
                                <td><?= h(number_format((float) $line['Unit_Price'], 2)) ?></td>
                                <td><?= h(number_format((float) $line['Sub_Total'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($detailPayments) > 0): ?>
                <h3>Payments</h3>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($detailPayments as $payment): ?>
                                <tr><td><?= h($payment['Payment_Date']) ?></td><td><?= h($payment['Payment_Method'] !== null ? $payment['Payment_Method'] : '-') ?></td><td><?= h(number_format((float) $payment['Amount'], 2)) ?></td><td><?= h($payment['Payment_Status']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif (isset($_GET['id'])): ?>
        <p class="management-empty">That purchase could not be found.</p>
    <?php endif; ?>
</section>
