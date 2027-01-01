<section class="dashboard-content">
    <div class="dashboard-section-heading report-heading">
        <div>
            <p class="topbar-kicker">Business insights</p>
            <h2><?= h($reportTypes[$type]) ?></h2>
        </div>
        <button class="login-button management-submit report-print" type="button" onclick="window.print()">Print report</button>
    </div>

    <section class="management-card report-filters" aria-label="Report filters">
        <form class="report-filter-form" action="index.php" method="get">
            <input type="hidden" name="page" value="reports">
            <div class="management-field">
                <label for="report_type">Report</label>
                <select id="report_type" name="type">
                    <?php foreach ($reportTypes as $value => $label): ?>
                        <option value="<?= h($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="management-field">
                <label for="report_from">From</label>
                <input type="date" id="report_from" name="from" value="<?= h($from) ?>" required>
            </div>
            <div class="management-field">
                <label for="report_to">To</label>
                <input type="date" id="report_to" name="to" value="<?= h($to) ?>" required>
            </div>
            <div class="management-field report-search">
                <label for="report_search">Search</label>
                <input type="search" id="report_search" name="q" value="<?= h($search) ?>" maxlength="100" placeholder="Search report">
            </div>
            <button class="login-button management-submit" type="submit">Apply</button>
        </form>
    </section>

    <?php if ($error !== ''): ?>
        <p class="form-alert" role="alert"><?= h($error) ?></p>
    <?php else: ?>
        <section class="management-card report-results" aria-label="Report results">
            <div class="report-summary">
                <h2><?= h($reportTypes[$type]) ?></h2>
                <p><?= count($rows) ?> records<?= in_array($type, array('sales', 'daily_sales', 'weekly_sales', 'monthly_sales', 'purchases', 'best_selling'), true) ? ' · Total ' . h(number_format($grandTotal, 2)) : '' ?></p>
            </div>

            <section class="report-charts" aria-labelledby="sales-charts-heading">
                <div class="report-charts-heading">
                    <h3 id="sales-charts-heading">Sales charts</h3>
                    <p>All charts use the selected date range. Search filters the report table only.</p>
                </div>
                <div class="report-chart-grid">
                    <?php foreach ($salesCharts as $chart): ?>
                        <figure class="report-chart">
                            <figcaption class="report-chart-caption">
                                <h4><?= h($chart['title']) ?></h4>
                                <?php if ($chart['note'] !== ''): ?>
                                    <span class="report-chart-note"><?= h($chart['note']) ?></span>
                                <?php endif; ?>
                            </figcaption>

                            <?php if (count($chart['rows']) > 0): ?>
                                <ul class="report-chart-list">
                                    <?php foreach ($chart['rows'] as $chartRow): ?>
                                        <?php $barWidth = $chart['max'] > 0 ? max(1, round(($chartRow['total'] / $chart['max']) * 100, 1)) : 0; ?>
                                        <li class="report-chart-row">
                                            <span class="report-chart-label"><?= h($chartRow['label']) ?></span>
                                            <div class="report-chart-track" aria-hidden="true">
                                                <span class="report-chart-bar" style="width: <?= number_format($barWidth, 1, '.', '') ?>%;"></span>
                                            </div>
                                            <strong class="report-chart-total"><?= h(number_format($chartRow['total'], 2)) ?></strong>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="management-empty">No sales data in this date range.</p>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php if (count($rows) > 0): ?>
                <div class="management-table-wrap">
                    <table class="management-table">
                        <thead>
                            <tr>
                                <?php foreach ($columns as $label): ?>
                                    <th scope="col"><?= h($label) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <?php foreach ($columns as $key => $label): ?>
                                        <td>
                                            <?php if (in_array($key, array('Total_Amount', 'Paid', 'Subtotal'), true) && $row[$key] !== null): ?>
                                                <?= h(number_format((float) $row[$key], 2)) ?>
                                            <?php else: ?>
                                                <?= h($row[$key] !== null && $row[$key] !== '' ? (string) $row[$key] : '-') ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="management-empty">No records match these filters.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</section>