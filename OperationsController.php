<?php

class OperationsRejected extends RuntimeException
{
}

class OperationsController
{
    private const MAX_QUANTITY = 2147483647;
    private const MAX_MONEY_CENTS = 9999999999;
    private const ID_LOCK = 'fieldstock_operation_id_generation';
    private const PAYMENT_METHODS = array('Cash', 'Card', 'Bank Transfer', 'Mobile Payment');

    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function purchases()
    {
        $term = $this->searchTerm();
        $pattern = '%' . $term . '%';
        $purchases = $this->rows(
            'SELECT pu.Purchase_ID, pu.Purchase_Date, pu.Total_Amount, pu.Purchase_Status,
                    s.Supplier_Name,
                    COALESCE((SELECT SUM(pm.Amount) FROM payments pm WHERE pm.Purchase_ID = pu.Purchase_ID), 0) AS Paid_Amount
             FROM purchases pu
             LEFT JOIN suppliers s ON s.Supplier_ID = pu.Supplier_ID
             WHERE ? = \'%%\' OR pu.Purchase_ID LIKE ? OR s.Supplier_Name LIKE ?
             ORDER BY pu.Purchase_Date DESC, pu.Purchase_ID DESC',
            'sss',
            array($pattern, $pattern, $pattern)
        );
        $suppliers = $this->rows(
            'SELECT Supplier_ID, Supplier_Name FROM suppliers ORDER BY Supplier_Name'
        );
        $products = $this->rows(
            'SELECT Product_ID, Product_Name, Unit_Price, Quantity
             FROM product
             WHERE Is_Active = 1
             ORDER BY Product_Name'
        );

        $detail = null;
        $detailLines = array();
        $detailPayments = array();
        $detailId = $this->queryId();
        if ($detailId !== '') {
            $detail = $this->row(
                'SELECT pu.Purchase_ID, pu.Purchase_Date, pu.Total_Amount, pu.Purchase_Status,
                        s.Supplier_Name
                 FROM purchases pu
                 LEFT JOIN suppliers s ON s.Supplier_ID = pu.Supplier_ID
                 WHERE pu.Purchase_ID = ?',
                's',
                array($detailId)
            );
            if ($detail) {
                $detailLines = $this->rows(
                    'SELECT d.Product_ID, p.Product_Name, d.Quantity, d.Unit_Price, d.Sub_Total
                     FROM purchase_details d
                     LEFT JOIN product p ON p.Product_ID = d.Product_ID
                     WHERE d.Purchase_ID = ?
                     ORDER BY d.Purchase_Detail_ID',
                    's',
                    array($detailId)
                );
                $detailPayments = $this->rows(
                    'SELECT Payment_Date, Payment_Method, Amount, Payment_Status
                     FROM payments WHERE Purchase_ID = ? ORDER BY Payment_Date, Payment_ID',
                    's',
                    array($detailId)
                );
            }
        }

        $this->render('purchases.php', 'Purchases', 'purchases', array(
            'success' => $this->flash('_flash_success'),
            'error' => $this->flash('_flash_error'),
            'csrfToken' => csrf_token(),
            'purchases' => $purchases,
            'suppliers' => $suppliers,
            'products' => $products,
            'term' => $term,
            'detail' => $detail,
            'detailLines' => $detailLines,
            'detailPayments' => $detailPayments
        ));
    }

    public function sales()
    {
        if (!isset($_SESSION['_sale_submission_token']) || !is_string($_SESSION['_sale_submission_token'])) {
            $_SESSION['_sale_submission_token'] = bin2hex(random_bytes(32));
        }
        $saleToken = $_SESSION['_sale_submission_token'];
        $term = $this->searchTerm();
        $pattern = '%' . $term . '%';
        $sales = $this->rows(
            'SELECT sa.Sale_ID, sa.Sale_Date, sa.Total_Amount, sa.Sale_Status,
                    u.Full_Name,
                    COALESCE((SELECT SUM(pm.Amount) FROM payments pm WHERE pm.Sale_ID = sa.Sale_ID), 0) AS Paid_Amount
             FROM sale sa
             LEFT JOIN users u ON u.User_ID = sa.User_ID
             WHERE ? = \'%%\' OR sa.Sale_ID LIKE ? OR u.Full_Name LIKE ?
             ORDER BY sa.Sale_Date DESC, sa.Sale_ID DESC',
            'sss',
            array($pattern, $pattern, $pattern)
        );
        $products = $this->rows(
            'SELECT Product_ID, Product_Name, Unit_Price, Quantity
             FROM product
             WHERE Is_Active = 1
             ORDER BY Product_Name'
        );

        $detail = null;
        $detailLines = array();
        $detailPayments = array();
        $detailId = $this->queryId();
        if ($detailId !== '') {
            $detail = $this->row(
                'SELECT sa.Sale_ID, sa.Sale_Date, sa.Total_Amount, sa.Sale_Status, u.Full_Name
                 FROM sale sa
                 LEFT JOIN users u ON u.User_ID = sa.User_ID
                 WHERE sa.Sale_ID = ?',
                's',
                array($detailId)
            );
            if ($detail) {
                $detailLines = $this->rows(
                    'SELECT d.Product_ID, p.Product_Name, d.Quantity, d.Unit_Price, d.Sub_Total
                     FROM sales_details d
                     LEFT JOIN product p ON p.Product_ID = d.Product_ID
                     WHERE d.Sale_ID = ?
                     ORDER BY CAST(SUBSTRING(d.Sale_Item_ID, 3) AS UNSIGNED), d.Sale_Item_ID',
                    's',
                    array($detailId)
                );
                $detailPayments = $this->rows(
                    'SELECT Payment_Date, Payment_Method, Amount, Payment_Status
                     FROM payments WHERE Sale_ID = ? ORDER BY Payment_Date, Payment_ID',
                    's',
                    array($detailId)
                );
            }
        }

        $this->render('sales.php', 'Sales', 'sales', array(
            'success' => $this->flash('_flash_success'),
            'error' => $this->flash('_flash_error'),
            'csrfToken' => csrf_token(),
            'saleToken' => $saleToken,
            'sales' => $sales,
            'products' => $products,
            'term' => $term,
            'detail' => $detail,
            'detailLines' => $detailLines,
            'detailPayments' => $detailPayments
        ));
    }

    public function payments()
    {
        $term = $this->searchTerm();
        $pattern = '%' . $term . '%';
        $targets = $this->rows(
            "SELECT 'sale' AS Target_Type, sa.Sale_ID AS Target_ID, sa.Sale_Date AS Target_Date,
                    sa.Total_Amount AS Total_Amount, sa.Sale_Status AS Target_Status,
                    COALESCE((SELECT SUM(pm.Amount) FROM payments pm WHERE pm.Sale_ID = sa.Sale_ID), 0) AS Paid_Amount
             FROM sale sa
             UNION ALL
             SELECT 'purchase' AS Target_Type, pu.Purchase_ID AS Target_ID, pu.Purchase_Date AS Target_Date,
                    pu.Total_Amount AS Total_Amount, pu.Purchase_Status AS Target_Status,
                    COALESCE((SELECT SUM(pm.Amount) FROM payments pm WHERE pm.Purchase_ID = pu.Purchase_ID), 0) AS Paid_Amount
             FROM purchases pu
             ORDER BY Target_Date DESC, Target_ID DESC"
        );
        $payments = $this->rows(
            'SELECT pm.Payment_ID, pm.Payment_Date, pm.Payment_Method, pm.Amount, pm.Payment_Status,
                    pm.Sale_ID, pm.Purchase_ID
             FROM payments pm
             WHERE ? = \'%%\' OR pm.Payment_ID LIKE ? OR pm.Sale_ID LIKE ? OR pm.Purchase_ID LIKE ?
             ORDER BY pm.Payment_Date DESC, pm.Payment_ID DESC',
            'ssss',
            array($pattern, $pattern, $pattern, $pattern)
        );

        $paymentReceipt = null;
        $receiptLines = array();
        $receiptError = '';
        $receiptId = isset($_GET['receipt']) && is_string($_GET['receipt']) ? trim($_GET['receipt']) : '';
        if ($receiptId !== '') {
            if (strlen($receiptId) > 10) {
                $receiptError = 'That payment receipt could not be found.';
            } else {
                $paymentReceipt = $this->row(
                    'SELECT pm.Payment_ID, pm.Payment_Date, pm.Payment_Method, pm.Amount, pm.Payment_Status,
                            pm.Sale_ID, pm.Purchase_ID,
                            CASE WHEN pm.Sale_ID IS NOT NULL THEN \'Sale\'
                                 WHEN pm.Purchase_ID IS NOT NULL THEN \'Purchase\'
                                 ELSE \'Unknown\' END AS Target_Type,
                            COALESCE(pm.Sale_ID, pm.Purchase_ID) AS Target_ID,
                            COALESCE(sa.Sale_Date, pu.Purchase_Date) AS Transaction_Date,
                            COALESCE(sa.Total_Amount, pu.Total_Amount) AS Transaction_Total,
                            COALESCE(sa.Sale_Status, pu.Purchase_Status) AS Transaction_Status,
                            COALESCE((
                                SELECT SUM(prior_payment.Amount)
                                FROM payments prior_payment
                                WHERE (pm.Sale_ID IS NOT NULL AND prior_payment.Sale_ID = pm.Sale_ID)
                                   OR (pm.Purchase_ID IS NOT NULL AND prior_payment.Purchase_ID = pm.Purchase_ID)
                            ), 0) AS Paid_To_Date,
                            u.Full_Name AS Recorded_By,
                            supplier.Supplier_Name
                     FROM payments pm
                     LEFT JOIN sale sa ON sa.Sale_ID = pm.Sale_ID
                     LEFT JOIN purchases pu ON pu.Purchase_ID = pm.Purchase_ID
                     LEFT JOIN users u ON u.User_ID = COALESCE(sa.User_ID, pu.User_ID)
                     LEFT JOIN suppliers supplier ON supplier.Supplier_ID = pu.Supplier_ID
                     WHERE pm.Payment_ID = ?',
                    's',
                    array($receiptId)
                );

                if (
                    !$paymentReceipt
                    || $paymentReceipt['Target_Type'] === 'Unknown'
                    || $paymentReceipt['Target_ID'] === null
                ) {
                    $paymentReceipt = null;
                    $receiptError = 'That payment receipt could not be found.';
                } elseif ($paymentReceipt['Sale_ID'] !== null) {
                    $receiptLines = $this->rows(
                        'SELECT d.Product_ID, p.Product_Name, d.Quantity, d.Unit_Price, d.Sub_Total
                         FROM sales_details d
                         LEFT JOIN product p ON p.Product_ID = d.Product_ID
                         WHERE d.Sale_ID = ?
                         ORDER BY d.Sale_Item_ID',
                        's',
                        array($paymentReceipt['Sale_ID'])
                    );
                } else {
                    $receiptLines = $this->rows(
                        'SELECT d.Product_ID, p.Product_Name, d.Quantity, d.Unit_Price, d.Sub_Total
                         FROM purchase_details d
                         LEFT JOIN product p ON p.Product_ID = d.Product_ID
                         WHERE d.Purchase_ID = ?
                         ORDER BY d.Purchase_Detail_ID',
                        's',
                        array($paymentReceipt['Purchase_ID'])
                    );
                }
            }
        }

        $this->render('payments.php', 'Payments', 'payments', array(
            'success' => $this->flash('_flash_success'),
            'error' => $this->flash('_flash_error'),
            'csrfToken' => csrf_token(),
            'targets' => $targets,
            'payments' => $payments,
            'term' => $term,
            'paymentMethods' => self::PAYMENT_METHODS,
            'paymentReceipt' => $paymentReceipt,
            'receiptLines' => $receiptLines,
            'receiptError' => $receiptError
        ));
    }

    public function stock()
    {
        $term = $this->searchTerm();
        $pattern = '%' . $term . '%';
        $products = $this->rows(
            'SELECT Product_ID, Product_Name, Unit_Price, Quantity, Reorder_Level
             FROM product
             WHERE Is_Active = 1
               AND (? = \'%%\' OR Product_ID LIKE ? OR Product_Name LIKE ?)
             ORDER BY Product_Name',
            'sss',
            array($pattern, $pattern, $pattern)
        );
        $transactions = $this->rows(
            'SELECT st.Transaction_ID, st.Transaction_Type, st.Quantity, st.Transaction_Date,
                    st.Description, p.Product_ID, p.Product_Name, u.Full_Name
             FROM stock_transaction st
             INNER JOIN product p ON p.Product_ID = st.Product_ID
             INNER JOIN users u ON u.User_ID = st.User_ID
             WHERE ? = \'%%\' OR p.Product_ID LIKE ? OR p.Product_Name LIKE ? OR st.Description LIKE ?
             ORDER BY st.Transaction_Date DESC, st.Transaction_ID DESC
             LIMIT 200',
            'ssss',
            array($pattern, $pattern, $pattern, $pattern)
        );

        $this->render('stock.php', 'Stock Management', 'stock', array(
            'success' => $this->flash('_flash_success'),
            'error' => $this->flash('_flash_error'),
            'csrfToken' => csrf_token(),
            'products' => $products,
            'transactions' => $transactions,
            'term' => $term
        ));
    }

    public function createPurchase()
    {
        if (!$this->verifyPost('purchases')) {
            return;
        }

        $supplierId = $this->postString('supplier_id');
        if ($supplierId === '' || strlen($supplierId) > 10) {
            $this->rejectForm('Choose a valid supplier.', 'purchases');
        }
        $lines = $this->parseLines(true, 'purchases');
        $userId = $this->currentUserId();
        $this->conn->begin_transaction();
        $inTransaction = true;
        $lockHeld = false;
        try {
            $this->acquireIdLock();
            $lockHeld = true;
            if (!$this->row(
                'SELECT Supplier_ID FROM suppliers WHERE Supplier_ID = ? FOR UPDATE',
                's',
                array($supplierId)
            )) {
                throw new OperationsRejected('The selected supplier no longer exists.');
            }

            $products = $this->lockProducts($lines);
            $totalCents = 0;
            foreach ($lines as $key => &$line) {
                if (!isset($products[$line['product_id']])) {
                    throw new OperationsRejected('One of the selected products no longer exists.');
                }
                $line['unit_price_cents'] = $line['price_cents'];
                $line['subtotal_cents'] = $this->checkedLineTotal(
                    $line['unit_price_cents'],
                    $line['quantity'],
                    $totalCents
                );
                $totalCents += $line['subtotal_cents'];
                if ($products[$line['product_id']]['quantity'] > self::MAX_QUANTITY - $line['quantity']) {
                    throw new OperationsRejected('The purchase would exceed the maximum stock quantity for a product.');
                }
            }
            unset($line);

            $purchaseId = $this->nextId('purchases');
            $purchaseDate = $this->databaseDate();
            $total = $this->centsToDecimal($totalCents);
            $status = 'Unpaid';
            $this->execute(
                'INSERT INTO purchases (Purchase_ID, Supplier_ID, User_ID, Purchase_Date, Total_Amount, Purchase_Status)
                 VALUES (?, ?, ?, ?, ?, ?)',
                'ssssss',
                array($purchaseId, $supplierId, $userId, $purchaseDate, $total, $status)
            );

            foreach ($lines as $line) {
                $detailId = $this->nextId('purchase_details');
                $unitPrice = $this->centsToDecimal($line['unit_price_cents']);
                $subtotal = $this->centsToDecimal($line['subtotal_cents']);
                $quantity = $line['quantity'];
                $productId = $line['product_id'];
                $this->execute(
                    'INSERT INTO purchase_details (Purchase_Detail_ID, Purchase_ID, Product_ID, Quantity, Unit_Price, Sub_Total)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    'sssiss',
                    array($detailId, $purchaseId, $productId, $quantity, $unitPrice, $subtotal)
                );
                $newQuantity = $products[$productId]['quantity'] + $quantity;
                $this->execute('UPDATE product SET Quantity = ? WHERE Product_ID = ?', 'is', array($newQuantity, $productId));
                $this->insertStockTransaction($productId, $userId, 'IN', $quantity, 'Purchase ' . $purchaseId);
            }
            $this->conn->commit();
            $inTransaction = false;
            $_SESSION['_flash_success'] = 'Purchase recorded and stock updated.';
        } catch (OperationsRejected $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
                $inTransaction = false;
            }
            $_SESSION['_flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
            }
            throw $exception;
        } finally {
            if ($lockHeld) {
                $this->releaseIdLock();
            }
        }
        redirect_to('index.php?page=purchases');
    }

    public function createSale()
    {
        if (!$this->verifyPost('sales')) {
            return;
        }
        $saleToken = $this->postString('sale_token');
        if (
            $saleToken === ''
            || !isset($_SESSION['_sale_submission_token'])
            || !is_string($_SESSION['_sale_submission_token'])
            || !hash_equals($_SESSION['_sale_submission_token'], $saleToken)
        ) {
            $this->rejectForm('This sale form has already been submitted or expired. Reload the page before trying again.', 'sales');
        }
        $lines = $this->parseLines(false, 'sales');
        $paymentMethod = $this->postString('payment_method');
        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            $this->rejectForm('Choose a valid payment method.', 'sales');
        }
        $userId = $this->currentUserId();
        $this->conn->begin_transaction();
        $inTransaction = true;
        $lockHeld = false;
        $receiptPaymentId = null;
        try {
            $this->acquireIdLock();
            $lockHeld = true;
            $products = $this->lockProducts($lines);
            $totalCents = 0;
            foreach ($lines as &$line) {
                $productId = $line['product_id'];
                if (!isset($products[$productId])) {
                    throw new OperationsRejected('One of the selected products no longer exists.');
                }
                if ($products[$productId]['quantity'] < $line['quantity']) {
                    throw new OperationsRejected('There is not enough stock for ' . $products[$productId]['name'] . '.');
                }
                $line['unit_price_cents'] = $this->moneyToCents($products[$productId]['price']);
                if ($line['unit_price_cents'] <= 0) {
                    throw new OperationsRejected('A selected product does not have a valid retail price.');
                }
                $line['subtotal_cents'] = $this->checkedLineTotal(
                    $line['unit_price_cents'],
                    $line['quantity'],
                    $totalCents
                );
                $totalCents += $line['subtotal_cents'];
            }
            unset($line);

            $saleId = $this->nextId('sale');
            $saleDate = $this->databaseDate();
            $total = $this->centsToDecimal($totalCents);
            $status = 'Paid';
            $this->execute(
                'INSERT INTO sale (Sale_ID, User_ID, Sale_Date, Total_Amount, Sale_Status)
                 VALUES (?, ?, ?, ?, ?)',
                'sssss',
                array($saleId, $userId, $saleDate, $total, $status)
            );
            foreach ($lines as $line) {
                $detailId = $this->nextId('sales_details');
                $unitPrice = $this->centsToDecimal($line['unit_price_cents']);
                $subtotal = $this->centsToDecimal($line['subtotal_cents']);
                $quantity = $line['quantity'];
                $productId = $line['product_id'];
                $this->execute(
                    'INSERT INTO sales_details (Sale_Item_ID, Sale_ID, Product_ID, Quantity, Unit_Price, Sub_Total)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    'sssiss',
                    array($detailId, $saleId, $productId, $quantity, $unitPrice, $subtotal)
                );
                $newQuantity = $products[$productId]['quantity'] - $quantity;
                $this->execute('UPDATE product SET Quantity = ? WHERE Product_ID = ?', 'is', array($newQuantity, $productId));
                $this->insertStockTransaction($productId, $userId, 'OUT', $quantity, 'Sale ' . $saleId);
            }
            $paymentId = $this->nextId('payments');
            $paymentStatus = 'Paid';
            $this->execute(
                'INSERT INTO payments (Payment_ID, Sale_ID, Purchase_ID, Payment_Date, Payment_Method, Amount, Payment_Status)
                 VALUES (?, ?, NULL, ?, ?, ?, ?)',
                'ssssss',
                array($paymentId, $saleId, $saleDate, $paymentMethod, $total, $paymentStatus)
            );
            $this->conn->commit();
            $inTransaction = false;
            unset($_SESSION['_sale_submission_token']);
            $_SESSION['_flash_success'] = 'Sale completed, payment recorded, and stock updated.';
            $receiptPaymentId = $paymentId;
        } catch (OperationsRejected $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
                $inTransaction = false;
            }
            $_SESSION['_flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
            }
            throw $exception;
        } finally {
            if ($lockHeld) {
                $this->releaseIdLock();
            }
        }
        if ($receiptPaymentId !== null) {
            redirect_to('index.php?page=payments&receipt=' . rawurlencode($receiptPaymentId));
        }
        redirect_to('index.php?page=sales');
    }

    public function createPayment()
    {
        if (!$this->verifyPost('payments')) {
            return;
        }
        $targetType = $this->postString('target_type');
        $targetId = $this->postString('target_id');
        $amountInput = $this->postString('amount');
        $paymentMethod = $this->postString('payment_method');
        $amountCents = $this->parseMoneyInput($amountInput);
        if (!in_array($targetType, array('sale', 'purchase'), true) || $targetId === '' || strlen($targetId) > 10) {
            $this->rejectForm('Choose a valid sale or purchase to pay.', 'payments');
        }
        if ($amountCents === null || $amountCents <= 0) {
            $this->rejectForm('Enter a positive payment amount with up to 2 decimal places.', 'payments');
        }
        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            $this->rejectForm('Choose a valid payment method.', 'payments');
        }
        $this->conn->begin_transaction();
        $inTransaction = true;
        $lockHeld = false;
        $savedPaymentId = null;
        try {
            $this->acquireIdLock();
            $lockHeld = true;
            if ($targetType === 'sale') {
                $target = $this->row('SELECT Total_Amount FROM sale WHERE Sale_ID = ? FOR UPDATE', 's', array($targetId));
                $targetColumn = 'Sale_ID';
                $statusColumn = 'Sale_Status';
            } else {
                $target = $this->row(
                    'SELECT Total_Amount FROM purchases WHERE Purchase_ID = ? FOR UPDATE',
                    's',
                    array($targetId)
                );
                $targetColumn = 'Purchase_ID';
                $statusColumn = 'Purchase_Status';
            }
            if (!$target) {
                throw new OperationsRejected('The selected sale or purchase no longer exists.');
            }
            $paidResult = $this->row(
                'SELECT COALESCE(SUM(Amount), 0) AS Paid_Amount FROM payments WHERE ' . $targetColumn . ' = ?',
                's',
                array($targetId)
            );
            $totalCents = $this->moneyToCents($target['Total_Amount']);
            $paidCents = $this->moneyToCents($paidResult['Paid_Amount']);
            if ($paidCents > $totalCents || $amountCents > $totalCents - $paidCents) {
                throw new OperationsRejected('The payment exceeds the remaining balance.');
            }

            $paymentId = $this->nextId('payments');
            $paymentDate = $this->databaseDate();
            $amount = $this->centsToDecimal($amountCents);
            $paymentStatus = 'Paid';
            if ($targetType === 'sale') {
                $this->execute(
                    'INSERT INTO payments (Payment_ID, Sale_ID, Purchase_ID, Payment_Date, Payment_Method, Amount, Payment_Status)
                     VALUES (?, ?, NULL, ?, ?, ?, ?)',
                    'ssssss',
                    array($paymentId, $targetId, $paymentDate, $paymentMethod, $amount, $paymentStatus)
                );
            } else {
                $this->execute(
                    'INSERT INTO payments (Payment_ID, Sale_ID, Purchase_ID, Payment_Date, Payment_Method, Amount, Payment_Status)
                     VALUES (?, NULL, ?, ?, ?, ?, ?)',
                    'ssssss',
                    array($paymentId, $targetId, $paymentDate, $paymentMethod, $amount, $paymentStatus)
                );
            }
            $newPaidCents = $paidCents + $amountCents;
            $targetStatus = $newPaidCents === $totalCents ? 'Paid' : 'Partial';
            $table = $targetType === 'sale' ? 'sale' : 'purchases';
            $idColumn = $targetType === 'sale' ? 'Sale_ID' : 'Purchase_ID';
            $this->execute(
                'UPDATE ' . $table . ' SET ' . $statusColumn . ' = ? WHERE ' . $idColumn . ' = ?',
                'ss',
                array($targetStatus, $targetId)
            );
            $this->conn->commit();
            $inTransaction = false;
            $_SESSION['_flash_success'] = 'Payment recorded successfully.';
            $savedPaymentId = $paymentId;
        } catch (OperationsRejected $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
                $inTransaction = false;
            }
            $_SESSION['_flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
            }
            throw $exception;
        } finally {
            if ($lockHeld) {
                $this->releaseIdLock();
            }
        }
        if ($savedPaymentId !== null) {
            redirect_to('index.php?page=payments&receipt=' . rawurlencode($savedPaymentId));
        }
        redirect_to('index.php?page=payments');
    }

    public function adjustStock()
    {
        if (!$this->verifyPost('stock')) {
            return;
        }
        $productId = $this->postString('product_id');
        $mode = $this->postString('adjustment_type');
        $quantityInput = $this->postString('quantity');
        $description = trim($this->postString('description'));
        if ($productId === '' || strlen($productId) > 10) {
            $this->rejectForm('Choose a valid product.', 'stock');
        }
        if (!in_array($mode, array('IN', 'OUT', 'SET'), true)) {
            $this->rejectForm('Choose IN, OUT, or SET for the adjustment.', 'stock');
        }
        if (mb_strlen($description, 'UTF-8') > 200) {
            $this->rejectForm('The adjustment description must be 200 characters or fewer.', 'stock');
        }
        if (!preg_match('/^\d{1,10}$/D', $quantityInput) || (float) $quantityInput > self::MAX_QUANTITY) {
            $this->rejectForm('Enter a valid whole-number quantity.', 'stock');
        }
        $quantity = (int) $quantityInput;
        if ($mode !== 'SET' && $quantity <= 0) {
            $this->rejectForm('IN and OUT adjustments must be greater than zero.', 'stock');
        }
        $userId = $this->currentUserId();
        $this->conn->begin_transaction();
        $inTransaction = true;
        $lockHeld = false;
        try {
            $this->acquireIdLock();
            $lockHeld = true;
            $product = $this->row(
                'SELECT Quantity FROM product WHERE Product_ID = ? AND Is_Active = 1 FOR UPDATE',
                's',
                array($productId)
            );
            if (!$product) {
                throw new OperationsRejected('The selected product no longer exists.');
            }
            $currentQuantity = (int) $product['Quantity'];
            if ($mode === 'IN') {
                if ($currentQuantity > self::MAX_QUANTITY - $quantity) {
                    throw new OperationsRejected('The adjustment would exceed the maximum stock quantity.');
                }
                $newQuantity = $currentQuantity + $quantity;
                $delta = $quantity;
                $transactionType = 'IN';
            } elseif ($mode === 'OUT') {
                if ($quantity > $currentQuantity) {
                    throw new OperationsRejected('There is not enough stock for this OUT adjustment.');
                }
                $newQuantity = $currentQuantity - $quantity;
                $delta = $quantity;
                $transactionType = 'OUT';
            } else {
                $newQuantity = $quantity;
                $delta = $newQuantity - $currentQuantity;
                $transactionType = 'ADJUSTMENT';
            }
            $this->execute('UPDATE product SET Quantity = ? WHERE Product_ID = ?', 'is', array($newQuantity, $productId));
            $this->insertStockTransaction(
                $productId,
                $userId,
                $transactionType,
                $delta,
                $description === '' ? 'Manual stock ' . $mode : $description
            );
            $this->conn->commit();
            $inTransaction = false;
            $_SESSION['_flash_success'] = 'Stock adjustment saved.';
        } catch (OperationsRejected $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
                $inTransaction = false;
            }
            $_SESSION['_flash_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($inTransaction) {
                $this->conn->rollback();
            }
            throw $exception;
        } finally {
            if ($lockHeld) {
                $this->releaseIdLock();
            }
        }
        redirect_to('index.php?page=stock');
    }

    private function render($view, $title, $activePage, array $vars)
    {
        $user = $_SESSION['user'];
        extract($vars, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . '/views/pages/' . $view;
        $content = ob_get_clean();
        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    private function rows($sql, $types = '', array $params = array())
    {
        $statement = $this->conn->prepare($sql);
        $this->bind($statement, $types, $params);
        $statement->execute();
        $result = $statement->get_result();
        $rows = array();
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $statement->close();
        return $rows;
    }

    private function row($sql, $types = '', array $params = array())
    {
        $rows = $this->rows($sql, $types, $params);
        return count($rows) ? $rows[0] : null;
    }

    private function execute($sql, $types = '', array $params = array())
    {
        $statement = $this->conn->prepare($sql);
        $this->bind($statement, $types, $params);
        $statement->execute();
        $affected = $statement->affected_rows;
        $statement->close();
        return $affected;
    }

    private function bind(mysqli_stmt $statement, $types, array &$params)
    {
        if ($types === '') {
            return;
        }
        $refs = array();
        foreach ($params as $key => &$value) {
            $refs[$key] = &$value;
        }
        array_unshift($refs, $types);
        call_user_func_array(array($statement, 'bind_param'), $refs);
    }

    private function parseLines($purchase, $page)
    {
        $productIds = isset($_POST['product_id']) && is_array($_POST['product_id']) ? $_POST['product_id'] : null;
        $quantities = isset($_POST['quantity']) && is_array($_POST['quantity']) ? $_POST['quantity'] : null;
        $prices = $purchase && isset($_POST['unit_price']) && is_array($_POST['unit_price'])
            ? $_POST['unit_price']
            : array();
        if ($productIds === null || $quantities === null) {
            $this->rejectForm('Add at least one complete product line.', $page);
        }
        if ($purchase && (!isset($_POST['unit_price']) || !is_array($_POST['unit_price']))) {
            $this->rejectForm('Add at least one complete product line.', $page);
        }
        $lines = array();
        $seen = array();
        foreach ($productIds as $key => $rawProductId) {
            $productId = is_string($rawProductId) ? trim($rawProductId) : '';
            $quantityInput = isset($quantities[$key]) && is_string($quantities[$key]) ? trim($quantities[$key]) : '';
            $priceInput = $purchase && isset($prices[$key]) && is_string($prices[$key]) ? trim($prices[$key]) : '';
            if ($productId === '' && $quantityInput === '' && (!$purchase || $priceInput === '')) {
                continue;
            }
            if ($productId === '' || $quantityInput === '' || ($purchase && $priceInput === '') || strlen($productId) > 10) {
                $this->rejectForm('Complete every product line or leave it entirely blank.', $page);
            }
            if (!preg_match('/^\d{1,10}$/D', $quantityInput) || (float) $quantityInput > self::MAX_QUANTITY) {
                $this->rejectForm('Enter a valid whole-number quantity for every product.', $page);
            }
            $quantity = (int) $quantityInput;
            if ($quantity <= 0) {
                $this->rejectForm('Product quantities must be greater than zero.', $page);
            }
            $priceCents = null;
            if ($purchase) {
                $priceCents = $this->parseMoneyInput($priceInput);
                if ($priceCents === null || $priceCents <= 0) {
                    $this->rejectForm('Enter a valid purchase unit price up to 99,999,999.99.', $page);
                }
            }
            $normalizedId = strtolower($productId);
            if (isset($seen[$normalizedId])) {
                $this->rejectForm('Each product may appear only once per transaction.', $page);
            }
            $seen[$normalizedId] = true;
            $lines[] = array(
                'product_id' => $productId,
                'quantity' => $quantity,
                'price_cents' => $priceCents
            );
        }
        if (count($lines) === 0) {
            $this->rejectForm('Add at least one complete product line.', $page);
        }
        return $lines;
    }

    private function lockProducts(array $lines)
    {
        $ids = array();
        foreach ($lines as $line) {
            $ids[] = $line['product_id'];
        }
        sort($ids, SORT_STRING);
        $products = array();
        foreach ($ids as $id) {
            $product = $this->row(
                'SELECT Product_ID, Product_Name, Quantity, Unit_Price
                 FROM product WHERE Product_ID = ? AND Is_Active = 1 FOR UPDATE',
                's',
                array($id)
            );
            if ($product) {
                $products[$product['Product_ID']] = array(
                    'name' => $product['Product_Name'],
                    'quantity' => (int) $product['Quantity'],
                    'price' => $product['Unit_Price']
                );
            }
        }
        return $products;
    }

    private function checkedLineTotal($unitPriceCents, $quantity, $currentTotal)
    {
        if ($unitPriceCents <= 0 || $quantity <= 0
            || $unitPriceCents > intdiv(self::MAX_MONEY_CENTS - $currentTotal, $quantity)) {
            throw new OperationsRejected('The transaction total exceeds the supported amount.');
        }
        $subtotal = $unitPriceCents * $quantity;
        if ($subtotal > self::MAX_MONEY_CENTS) {
            throw new OperationsRejected('A line total exceeds the supported amount.');
        }
        return $subtotal;
    }

    private function acquireIdLock()
    {
        $result = $this->conn->query(
            "SELECT GET_LOCK('" . self::ID_LOCK . "', 5) AS lock_acquired"
        )->fetch_assoc();
        if (!$result || (int) $result['lock_acquired'] !== 1) {
            throw new OperationsRejected('Another stock operation is in progress. Please try again.');
        }
    }

    private function releaseIdLock()
    {
        $this->conn->query("SELECT RELEASE_LOCK('" . self::ID_LOCK . "')");
    }

    private function nextId($kind)
    {
        $definitions = array(
            'purchases' => array('purchases', 'Purchase_ID', 'PUR'),
            'purchase_details' => array('purchase_details', 'Purchase_Detail_ID', 'PD'),
            'sale' => array('sale', 'Sale_ID', 'S'),
            'sales_details' => array('sales_details', 'Sale_Item_ID', 'SD'),
            'payments' => array('payments', 'Payment_ID', 'PAY'),
            'stock_transaction' => array('stock_transaction', 'Transaction_ID', 'ST')
        );
        if (!isset($definitions[$kind])) {
            throw new LogicException('Unknown operation ID sequence.');
        }
        list($table, $column, $prefix) = $definitions[$kind];
        $start = strlen($prefix) + 1;
        $pattern = '^' . $prefix . '[0-9]+$';
        $result = $this->conn->query(
            'SELECT COALESCE(MAX(CAST(SUBSTRING(' . $column . ', ' . $start . ') AS UNSIGNED)), 0) + 1 AS next_id
             FROM ' . $table . "
             WHERE " . $column . " REGEXP '" . $pattern . "'"
        )->fetch_assoc();
        $next = (int) $result['next_id'];
        $maxDigits = 10 - strlen($prefix);
        if ($next < 1 || strlen((string) $next) > $maxDigits) {
            throw new OperationsRejected('No more IDs are available for this operation.');
        }
        return $prefix . str_pad((string) $next, min(3, $maxDigits), '0', STR_PAD_LEFT);
    }

    private function insertStockTransaction($productId, $userId, $type, $quantity, $description)
    {
        $transactionId = $this->nextId('stock_transaction');
        $date = $this->databaseDate();
        $this->execute(
            'INSERT INTO stock_transaction
             (Transaction_ID, Product_ID, User_ID, Transaction_Type, Quantity, Transaction_Date, Description)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ssssiss',
            array($transactionId, $productId, $userId, $type, $quantity, $date, $description)
        );
    }

    private function verifyPost($page)
    {
        if (!csrf_is_valid()) {
            $this->rejectForm('Your form expired. Please reload and try again.', $page);
        }
        return true;
    }

    private function rejectForm($message, $page)
    {
        $_SESSION['_flash_error'] = $message;
        redirect_to('index.php?page=' . $page);
    }

    private function currentUserId()
    {
        $id = isset($_SESSION['user']['id']) && is_string($_SESSION['user']['id'])
            ? $_SESSION['user']['id']
            : '';
        if ($id === '' || strlen($id) > 10) {
            $this->rejectForm('Your user session is invalid. Sign in again.', 'dashboard');
        }
        return $id;
    }

    private function postString($key)
    {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
    }

    private function searchTerm()
    {
        return isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    }

    private function queryId()
    {
        return isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
    }

    private function flash($key)
    {
        $value = isset($_SESSION[$key]) && is_string($_SESSION[$key]) ? $_SESSION[$key] : '';
        unset($_SESSION[$key]);
        return $value;
    }

    private function parseMoneyInput($value)
    {
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) {
            return null;
        }
        $parts = explode('.', $value, 2);
        $fraction = isset($parts[1]) ? str_pad($parts[1], 2, '0') : '00';
        return ((int) $parts[0] * 100) + (int) $fraction;
    }

    private function moneyToCents($value)
    {
        $value = (string) $value;
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) {
            throw new OperationsRejected('A stored amount is invalid.');
        }
        $cents = $this->parseMoneyInput($value);
        if ($cents === null || $cents > self::MAX_MONEY_CENTS) {
            throw new OperationsRejected('A stored amount exceeds the supported amount.');
        }
        return $cents;
    }

    private function centsToDecimal($cents)
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function databaseDate()
    {
        $row = $this->conn->query('SELECT CURDATE() AS business_date')->fetch_assoc();
        return $row['business_date'];
    }
}
