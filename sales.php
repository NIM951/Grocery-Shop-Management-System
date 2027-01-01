<section class="dashboard-content">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Operations</p>
            <h2>Sales</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?><p class="success-alert" role="status"><?= h($success) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= h($error) ?></p><?php endif; ?>

    <div class="management-grid">
        <section class="management-card" aria-labelledby="sale-create-heading">
            <h2 id="sale-create-heading">Create a sale</h2>
            <p class="management-card-intro">Retail prices are taken from the current product records. Stock and payment are updated together.</p>
            <?php if (count($products) === 0): ?>
                <p class="form-alert" role="alert">Add products before recording a sale.</p>
            <?php else: ?>
                <form class="management-form" action="index.php?page=sales" method="post" data-transaction-form>
                    <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="sale_token" value="<?= h($saleToken) ?>">
                    <div class="transaction-lines" data-transaction-lines>
                        <fieldset class="management-field transaction-line" data-transaction-line>
                            <legend>Product line 1</legend>
                            <label for="sale_product_0">Product</label>
                            <select id="sale_product_0" name="product_id[]" data-line-price>
                                <option value="">Select a product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= h($product['Product_ID']) ?>" data-unit-price="<?= h(number_format((float) $product['Unit_Price'], 2, '.', '')) ?>" <?= (int) $product['Quantity'] < 1 ? 'disabled' : '' ?>>
                                        <?= h($product['Product_Name']) ?> · <?= h(number_format((float) $product['Unit_Price'], 2)) ?> · stock <?= h($product['Quantity']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="sale_quantity_0">Quantity</label>
                            <input type="number" id="sale_quantity_0" name="quantity[]" min="1" max="2147483647" step="1" data-line-quantity>
                            <p class="transaction-line-total">Subtotal: <output data-line-subtotal>0.00</output></p>
                            <button class="text-link transaction-remove-line" type="button" data-remove-line hidden>Remove product</button>
                        </fieldset>
                    </div>
                    <template data-sale-line-template>
                        <fieldset class="management-field transaction-line" data-transaction-line>
                            <legend>Product line</legend>
                            <label for="sale_product_template">Product</label>
                            <select id="sale_product_template" name="product_id[]" data-line-price>
                                <option value="">Select a product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= h($product['Product_ID']) ?>" data-unit-price="<?= h(number_format((float) $product['Unit_Price'], 2, '.', '')) ?>" <?= (int) $product['Quantity'] < 1 ? 'disabled' : '' ?>>
                                        <?= h($product['Product_Name']) ?> · <?= h(number_format((float) $product['Unit_Price'], 2)) ?> · stock <?= h($product['Quantity']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="sale_quantity_template">Quantity</label>
                            <input type="number" id="sale_quantity_template" name="quantity[]" min="1" max="2147483647" step="1" data-line-quantity>
                            <p class="transaction-line-total">Subtotal: <output data-line-subtotal>0.00</output></p>
                            <button class="text-link transaction-remove-line" type="button" data-remove-line>Remove product</button>
                        </fieldset>
                    </template>
                    <button class="text-link transaction-add-line" type="button" data-add-sale-line>+ Add product</button>
                    <p class="transaction-total">Sale total: <output data-transaction-total aria-live="polite">0.00</output></p>
                    <div class="management-field">
                        <label for="sale_payment_method">Payment method</label>
                        <select id="sale_payment_method" name="payment_method" required>
                            <option value="">Select a method</option>
                            <?php foreach (array('Cash', 'Card', 'Bank Transfer', 'Mobile Payment') as $method): ?>
                                <option value="<?= h($method) ?>"><?= h($method) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="login-button management-submit" type="submit">Complete sale</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="management-card" aria-labelledby="sale-history-heading">
            <h2 id="sale-history-heading">Sales history</h2>
            <form class="management-form" action="index.php" method="get">
                <input type="hidden" name="page" value="sales">
                <div class="management-field">
                    <label for="sale_search">Search by sale or cashier</label>
                    <input type="search" id="sale_search" name="q" value="<?= h($term) ?>">
                </div>
                <button class="login-button management-submit" type="submit">Search</button>
            </form>
            <?php if (count($sales) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead><tr><th>Sale</th><th>Date</th><th>Cashier</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($sales as $sale): ?>
                                <tr>
                                    <td><a href="index.php?page=sales&amp;id=<?= rawurlencode($sale['Sale_ID']) ?>"><?= h($sale['Sale_ID']) ?></a></td>
                                    <td><?= h($sale['Sale_Date']) ?></td>
                                    <td><?= h($sale['Full_Name'] !== null ? $sale['Full_Name'] : '-') ?></td>
                                    <td><?= h(number_format((float) $sale['Total_Amount'], 2)) ?></td>
                                    <td><?= h(number_format((float) $sale['Paid_Amount'], 2)) ?></td>
                                    <td><?= h($sale['Sale_Status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No sales match this search.</p>
            <?php endif; ?>
        </section>
    </div>

    <?php if ($detail !== null): ?>
        <section class="management-card" aria-labelledby="sale-receipt-heading">
            <h2 id="sale-receipt-heading">Receipt · <?= h($detail['Sale_ID']) ?></h2>
            <p class="management-card-intro">
                <?= h($detail['Sale_Date']) ?> · Cashier <?= h($detail['Full_Name'] !== null ? $detail['Full_Name'] : 'unavailable') ?>
                · <?= h($detail['Sale_Status']) ?>
            </p>
            <div class="management-table-wrap">
                <table class="management-table">
                    <thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($detailLines as $line): ?>
                            <tr>
                                <td><?= h($line['Product_Name'] !== null ? $line['Product_Name'] : $line['Product_ID']) ?></td>
                                <td><?= h($line['Quantity']) ?></td>
                                <td><?= h(number_format((float) $line['Unit_Price'], 2)) ?></td>
                                <td><?= h(number_format((float) $line['Sub_Total'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr><th colspan="3">Total</th><th><?= h(number_format((float) $detail['Total_Amount'], 2)) ?></th></tr>
                    </tbody>
                </table>
            </div>
            <?php if (count($detailPayments) > 0): ?>
                <p class="management-card-intro">Payment</p>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead><tr><th>Date</th><th>Method</th><th>Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($detailPayments as $payment): ?>
                                <tr><td><?= h($payment['Payment_Date']) ?></td><td><?= h($payment['Payment_Method'] !== null ? $payment['Payment_Method'] : '-') ?></td><td><?= h(number_format((float) $payment['Amount'], 2)) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif (isset($_GET['id'])): ?>
        <p class="management-empty">That sale could not be found.</p>
    <?php endif; ?>
</section>