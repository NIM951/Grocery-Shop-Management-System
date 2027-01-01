<section class="dashboard-content<?= $paymentReceipt !== null ? ' payment-receipt-page' : '' ?>">
    <div class="dashboard-section-heading">
        <div>
            <p class="topbar-kicker">Operations</p>
            <h2>Payments</h2>
        </div>
    </div>

    <?php if ($success !== ''): ?><p class="success-alert" role="status"><?= h($success) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="form-alert" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($receiptError !== ''): ?><p class="form-alert" role="alert"><?= h($receiptError) ?></p><?php endif; ?>

    <?php if ($paymentReceipt !== null): ?>
        <div class="payment-receipt-actions">
            <a class="text-link" href="index.php?page=payments">Back to payments</a>
            <button class="login-button management-submit report-print" type="button" onclick="window.print()">Print bill</button>
        </div>

        <section class="management-card payment-receipt-card" aria-labelledby="payment-receipt-heading">
            <header class="payment-receipt-header">
                <div>
                    <p class="topbar-kicker">Fieldstock</p>
                    <h2 id="payment-receipt-heading">Payment receipt</h2>
                    <p>Grocery Shop Management System</p>
                </div>
                <div class="payment-receipt-number">
                    <span>Receipt number</span>
                    <strong><?= h($paymentReceipt['Payment_ID']) ?></strong>
                </div>
            </header>

            <dl class="payment-receipt-details">
                <div>
                    <dt>Payment date</dt>
                    <dd><?= h($paymentReceipt['Payment_Date']) ?></dd>
                </div>
                <div>
                    <dt>Payment method</dt>
                    <dd><?= h($paymentReceipt['Payment_Method'] !== null ? $paymentReceipt['Payment_Method'] : '-') ?></dd>
                </div>
                <div>
                    <dt><?= h($paymentReceipt['Target_Type']) ?> reference</dt>
                    <dd><?= h($paymentReceipt['Target_ID']) ?></dd>
                </div>
                <div>
                    <dt>Transaction date</dt>
                    <dd><?= h($paymentReceipt['Transaction_Date']) ?></dd>
                </div>
                <div>
                    <dt>Recorded by</dt>
                    <dd><?= h($paymentReceipt['Recorded_By'] !== null ? $paymentReceipt['Recorded_By'] : '-') ?></dd>
                </div>
                <?php if ($paymentReceipt['Target_Type'] === 'Purchase'): ?>
                    <div>
                        <dt>Supplier</dt>
                        <dd><?= h($paymentReceipt['Supplier_Name'] !== null ? $paymentReceipt['Supplier_Name'] : '-') ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Payment status</dt>
                    <dd><?= h($paymentReceipt['Payment_Status'] !== null ? $paymentReceipt['Payment_Status'] : '-') ?></dd>
                </div>
            </dl>

            <div class="management-table-wrap">
                <table class="management-table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Quantity</th>
                            <th scope="col">Unit price</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receiptLines as $line): ?>
                            <tr>
                                <td><?= h($line['Product_Name'] !== null ? $line['Product_Name'] : $line['Product_ID']) ?></td>
                                <td><?= h($line['Quantity']) ?></td>
                                <td>Rs. <?= h(number_format((float) $line['Unit_Price'], 2)) ?></td>
                                <td>Rs. <?= h(number_format((float) $line['Sub_Total'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($receiptLines) === 0): ?>
                            <tr><td colspan="4">No transaction line items are available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <dl class="payment-receipt-totals">
                <div>
                    <dt>Transaction total</dt>
                    <dd>Rs. <?= h(number_format((float) $paymentReceipt['Transaction_Total'], 2)) ?></dd>
                </div>
                <div>
                    <dt>This payment</dt>
                    <dd>Rs. <?= h(number_format((float) $paymentReceipt['Amount'], 2)) ?></dd>
                </div>
                <div>
                    <dt>Total paid</dt>
                    <dd>Rs. <?= h(number_format((float) $paymentReceipt['Paid_To_Date'], 2)) ?></dd>
                </div>
                <div>
                    <dt>Balance due</dt>
                    <dd>Rs. <?= h(number_format(max(0, (float) $paymentReceipt['Transaction_Total'] - (float) $paymentReceipt['Paid_To_Date']), 2)) ?></dd>
                </div>
            </dl>
            <p class="payment-receipt-thanks">Thank you.</p>
        </section>
    <?php else: ?>
    <div class="management-grid">
        <section class="management-card" aria-labelledby="payment-entry-heading">
            <h2 id="payment-entry-heading">Record a payment</h2>
            <p class="management-card-intro">Payments are applied to an outstanding sale or purchase balance.</p>
            <form class="management-form" action="index.php?page=payments" method="post">
                <input type="hidden" name="_csrf_token" value="<?= h($csrfToken) ?>">
                <div class="management-field">
                    <label for="payment_target_type">Payment target</label>
                    <select id="payment_target_type" name="target_type" required>
                        <option value="">Select a target type</option>
                        <option value="sale">Sale</option>
                        <option value="purchase">Purchase</option>
                    </select>
                </div>
                <div class="management-field">
                    <label for="payment_target_id">Sale or purchase ID</label>
                    <input type="text" id="payment_target_id" name="target_id" maxlength="10" list="payment-target-list" required>
                    <datalist id="payment-target-list">
                        <?php foreach ($targets as $target): ?>
                            <?php $remaining = max(0, (float) $target['Total_Amount'] - (float) $target['Paid_Amount']); ?>
                            <?php if ($remaining > 0): ?>
                                <option value="<?= h($target['Target_ID']) ?>"><?= h(ucfirst($target['Target_Type'])) ?> · due <?= h(number_format($remaining, 2)) ?> · <?= h($target['Target_Status']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="management-field">
                    <label for="payment_amount">Amount</label>
                    <input type="number" id="payment_amount" name="amount" min="0.01" max="99999999.99" step="0.01" required>
                </div>
                <div class="management-field">
                    <label for="payment_method">Payment method</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="">Select a method</option>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?= h($method) ?>"><?= h($method) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="login-button management-submit" type="submit">Save payment</button>
            </form>
        </section>

        <section class="management-card" aria-labelledby="payment-targets-heading">
            <h2 id="payment-targets-heading">Outstanding balances</h2>
            <?php
                $dueTargets = array();
                foreach ($targets as $target) {
                    if ((float) $target['Total_Amount'] > (float) $target['Paid_Amount']) {
                        $dueTargets[] = $target;
                    }
                }
            ?>
            <?php if (count($dueTargets) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead><tr><th>Type</th><th>ID</th><th>Date</th><th>Total</th><th>Paid</th><th>Due</th></tr></thead>
                        <tbody>
                            <?php foreach ($dueTargets as $target): ?>
                                <?php $due = max(0, (float) $target['Total_Amount'] - (float) $target['Paid_Amount']); ?>
                                <tr>
                                    <td><?= h(ucfirst($target['Target_Type'])) ?></td>
                                    <td><?= h($target['Target_ID']) ?></td>
                                    <td><?= h($target['Target_Date']) ?></td>
                                    <td><?= h(number_format((float) $target['Total_Amount'], 2)) ?></td>
                                    <td><?= h(number_format((float) $target['Paid_Amount'], 2)) ?></td>
                                    <td><?= h(number_format($due, 2)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">There are no outstanding balances.</p>
            <?php endif; ?>
        </section>
    </div>

    <section class="management-card" aria-labelledby="payment-history-heading">
        <h2 id="payment-history-heading">Payment history</h2>
        <form class="management-form" action="index.php" method="get">
            <input type="hidden" name="page" value="payments">
            <div class="management-field">
                <label for="payment_search">Search by payment, sale, or purchase ID</label>
                <input type="search" id="payment_search" name="q" value="<?= h($term) ?>">
            </div>
            <button class="login-button management-submit" type="submit">Search</button>
        </form>
        <?php if (count($payments) > 0): ?>
            <div class="management-table-wrap">
                <table class="management-table">
                    <thead><tr><th>Payment</th><th>Date</th><th>Target</th><th>Method</th><th>Amount</th><th>Status</th><th>Bill</th></tr></thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= h($payment['Payment_ID']) ?></td>
                                <td><?= h($payment['Payment_Date']) ?></td>
                                <td><?= $payment['Sale_ID'] !== null ? 'Sale ' . h($payment['Sale_ID']) : 'Purchase ' . h($payment['Purchase_ID']) ?></td>
                                <td><?= h($payment['Payment_Method'] !== null ? $payment['Payment_Method'] : '-') ?></td>
                                <td><?= h(number_format((float) $payment['Amount'], 2)) ?></td>
                                <td><?= h($payment['Payment_Status']) ?></td>
                                <td><a class="text-link" href="index.php?page=payments&amp;receipt=<?= rawurlencode($payment['Payment_ID']) ?>">View / print</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="management-empty">No payments match this search.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</section>
