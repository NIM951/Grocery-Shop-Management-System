<?php

class ShopController
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function dashboard()
    {
        $user = $_SESSION['user'];
        $success = isset($_SESSION['_flash_success']) ? $_SESSION['_flash_success'] : '';
        unset($_SESSION['_flash_success']);

        $totals = $this->conn->query(
            'SELECT (SELECT COUNT(*) FROM product WHERE Is_Active = 1) AS total_products,
                    (SELECT COUNT(*) FROM suppliers) AS total_suppliers,
                    (SELECT COUNT(*) FROM product WHERE Is_Active = 1 AND Quantity <= Reorder_Level) AS low_stock_products,
                    (SELECT COALESCE(SUM(Total_Amount), 0) FROM sale WHERE Sale_Date = CURDATE()) AS today_sales_total'
        )->fetch_assoc();
        $totalProducts = (int) $totals['total_products'];
        $totalSuppliers = (int) $totals['total_suppliers'];
        $lowStockProducts = (int) $totals['low_stock_products'];
        $todaySalesTotal = (float) $totals['today_sales_total'];

        $alertTotals = $this->conn->query(
            'SELECT SUM(CASE WHEN Quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock,
                    SUM(CASE WHEN Quantity > 0 AND Quantity <= Reorder_Level THEN 1 ELSE 0 END) AS low_stock,
                    SUM(CASE WHEN Expiry_Date >= CURDATE()
                              AND Expiry_Date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                             THEN 1 ELSE 0 END) AS expiring,
                    SUM(CASE WHEN Expiry_Date < CURDATE()
                             THEN 1 ELSE 0 END) AS expired
             FROM product
             WHERE Is_Active = 1'
        )->fetch_assoc();
        $notificationTotals = array(
            'out_of_stock' => (int) $alertTotals['out_of_stock'],
            'low_stock' => (int) $alertTotals['low_stock'],
            'expiring' => (int) $alertTotals['expiring'],
            'expired' => (int) $alertTotals['expired']
        );
        $notificationResult = $this->conn->query(
            'SELECT Product_ID, Product_Name, Quantity, Reorder_Level, Expiry_Date,
                    DATEDIFF(Expiry_Date, CURDATE()) AS Days_Remaining
             FROM product
             WHERE Is_Active = 1
               AND (Quantity = 0
                    OR Quantity <= Reorder_Level
                    OR (Expiry_Date IS NOT NULL AND Expiry_Date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)))
             ORDER BY CASE WHEN Expiry_Date < CURDATE() THEN 0
                           WHEN Quantity = 0 THEN 1
                           WHEN Quantity <= Reorder_Level THEN 2 ELSE 3 END,
                      Expiry_Date ASC
             LIMIT 50'
        );
        $notifications = array();
        while ($notification = $notificationResult->fetch_assoc()) {
            $notification['Alerts'] = array();
            if ((int) $notification['Quantity'] === 0) {
                $notification['Alerts'][] = 'Out of stock';
            } elseif ((int) $notification['Quantity'] <= (int) $notification['Reorder_Level']) {
                $notification['Alerts'][] = 'Low stock';
            }
            if ($notification['Expiry_Date'] !== null) {
                if ((int) $notification['Days_Remaining'] < 0) {
                    $notification['Alerts'][] = 'Expired';
                } elseif ((int) $notification['Days_Remaining'] <= 30) {
                    $notification['Alerts'][] = 'Expiring soon';
                }
            }
            $notifications[] = $notification;
        }

        ob_start();
        require dirname(__DIR__) . '/views/pages/dashboard.php';
        $content = ob_get_clean();
        $title = 'Dashboard';
        $activePage = 'dashboard';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    public function categories()
    {
        $user = $_SESSION['user'];
        $success = isset($_SESSION['_flash_success']) ? $_SESSION['_flash_success'] : '';
        $error = isset($_SESSION['_flash_error']) ? $_SESSION['_flash_error'] : '';
        unset($_SESSION['_flash_success'], $_SESSION['_flash_error']);
        $csrfToken = csrf_token();

        $result = $this->conn->query(
            'SELECT Category_ID, Category_Name, Description, Status
             FROM categories
             ORDER BY Category_Name'
        );
        $categories = array();
        while ($category = $result->fetch_assoc()) {
            $categories[] = $category;
        }

        $editingCategoryId = isset($_GET['edit']) && is_string($_GET['edit']) ? trim($_GET['edit']) : '';
        $editingCategory = null;
        if ($editingCategoryId !== '') {
            $editStatement = $this->conn->prepare(
                'SELECT Category_ID, Category_Name, Description, Status
                 FROM categories
                 WHERE Category_ID = ?
                 LIMIT 1'
            );
            $editStatement->bind_param('s', $editingCategoryId);
            $editStatement->execute();
            $editingCategory = $editStatement->get_result()->fetch_assoc();
            $editStatement->close();
        }

        $productResult = $this->conn->query(
            'SELECT Category_ID, Product_Name
             FROM product
             WHERE Category_ID IS NOT NULL AND Is_Active = 1
             ORDER BY Product_Name'
        );
        $productsByCategory = array();
        while ($product = $productResult->fetch_assoc()) {
            $categoryId = $product['Category_ID'];
            if (!isset($productsByCategory[$categoryId])) {
                $productsByCategory[$categoryId] = array();
            }
            $productsByCategory[$categoryId][] = $product['Product_Name'];
        }

        ob_start();
        require dirname(__DIR__) . '/views/pages/categories.php';
        $content = ob_get_clean();
        $title = 'Categories';
        $activePage = 'categories';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    public function handleCategoryPost()
    {
        if (!csrf_is_valid()) {
            $_SESSION['_flash_error'] = 'Your category form expired. Please try again.';
            redirect_to('index.php?page=categories');
        }

        $action = $this->postString('category_action');
        switch ($action) {
            case 'create':
                $this->createCategory();
                break;
            case 'edit':
                $this->updateCategory();
                break;
            case 'delete':
                $this->deleteCategory();
                break;
            default:
                $_SESSION['_flash_error'] = 'Choose a valid category action.';
                redirect_to('index.php?page=categories');
        }
    }

    public function products()
    {
        $user = $_SESSION['user'];
        $success = isset($_SESSION['_flash_success']) ? $_SESSION['_flash_success'] : '';
        $error = isset($_SESSION['_flash_error']) ? $_SESSION['_flash_error'] : '';
        unset($_SESSION['_flash_success'], $_SESSION['_flash_error']);
        $csrfToken = csrf_token();
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $categoryFilter = isset($_GET['category_id']) && is_string($_GET['category_id'])
            ? trim($_GET['category_id'])
            : '';
        if (mb_strlen($search, 'UTF-8') > 100) {
            $error = 'Search text must be 100 characters or fewer.';
            $search = '';
        }

        $categoryResult = $this->conn->query(
            "SELECT Category_ID, Category_Name, Status
             FROM categories
             ORDER BY Category_Name"
        );
        $categories = array();
        while ($category = $categoryResult->fetch_assoc()) {
            $categories[] = $category;
        }

        $supplierResult = $this->conn->query(
            'SELECT Supplier_ID, Supplier_Name
             FROM suppliers
             ORDER BY Supplier_Name'
        );
        $suppliers = array();
        while ($supplier = $supplierResult->fetch_assoc()) {
            $suppliers[] = $supplier;
        }

        $editingProductId = isset($_GET['edit']) && is_string($_GET['edit']) ? trim($_GET['edit']) : '';
        $editingProduct = null;
        if ($editingProductId !== '') {
            $editStatement = $this->conn->prepare(
                'SELECT Product_ID, Product_Name, Category_ID, Supplier_ID, Unit_Price,
                        Quantity, Reorder_Level, Expiry_Date, Description
                 FROM product
                 WHERE Product_ID = ? AND Is_Active = 1
                 LIMIT 1'
            );
            $editStatement->bind_param('s', $editingProductId);
            $editStatement->execute();
            $editingProduct = $editStatement->get_result()->fetch_assoc();
            $editStatement->close();
        }

        $requestedProductCategoryId = isset($_GET['new_category_id']) && is_string($_GET['new_category_id'])
            ? trim($_GET['new_category_id'])
            : '';
        $selectedProductCategoryId = '';
        if ($editingProduct !== null) {
            $selectedProductCategoryId = $editingProduct['Category_ID'];
        } elseif ($requestedProductCategoryId !== '') {
            foreach ($categories as $category) {
                if ($category['Category_ID'] === $requestedProductCategoryId && $category['Status'] === 'Active') {
                    $selectedProductCategoryId = $category['Category_ID'];
                    break;
                }
            }
        }

        $searchPattern = '%' . $search . '%';
        $productStatement = $this->conn->prepare(
            'SELECT p.Product_ID, p.Product_Name, p.Unit_Price, p.Quantity,
                    p.Reorder_Level, p.Expiry_Date, c.Category_Name, s.Supplier_Name
             FROM product p
             LEFT JOIN categories c ON c.Category_ID = p.Category_ID
             LEFT JOIN suppliers s ON s.Supplier_ID = p.Supplier_ID
             WHERE p.Is_Active = 1
               AND (p.Product_Name LIKE ? OR c.Category_Name LIKE ?)
               AND (? = \'\' OR p.Category_ID = ?)
             ORDER BY CAST(SUBSTRING(p.Product_ID, 2) AS UNSIGNED), p.Product_ID'
        );
        $productStatement->bind_param('ssss', $searchPattern, $searchPattern, $categoryFilter, $categoryFilter);
        $productStatement->execute();
        $productResult = $productStatement->get_result();
        $products = array();
        while ($product = $productResult->fetch_assoc()) {
            $products[] = $product;
        }
        $productStatement->close();

        $archivedProducts = array();
        $archivedResult = $this->conn->query(
            'SELECT p.Product_ID, p.Product_Name, c.Category_Name, s.Supplier_Name
             FROM product p
             LEFT JOIN categories c ON c.Category_ID = p.Category_ID
             LEFT JOIN suppliers s ON s.Supplier_ID = p.Supplier_ID
             WHERE p.Is_Active = 0
             ORDER BY CAST(SUBSTRING(p.Product_ID, 2) AS UNSIGNED), p.Product_ID'
        );
        while ($product = $archivedResult->fetch_assoc()) {
            $archivedProducts[] = $product;
        }

        $hasActiveCategory = false;
        foreach ($categories as $category) {
            if ($category['Status'] === 'Active') {
                $hasActiveCategory = true;
                break;
            }
        }
        $canAddProduct = count($suppliers) > 0 && ($hasActiveCategory || $editingProduct !== null);

        ob_start();
        require dirname(__DIR__) . '/views/pages/products.php';
        $content = ob_get_clean();
        $title = 'Products';
        $activePage = 'products';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    public function handleProductPost()
    {
        if (!csrf_is_valid()) {
            $_SESSION['_flash_error'] = 'Your product form expired. Please try again.';
            redirect_to('index.php?page=products');
        }

        switch ($this->postString('product_action')) {
            case 'create':
                $this->createProduct();
                break;
            case 'edit':
                $this->updateProduct();
                break;
            case 'archive':
                $this->archiveProduct();
                break;
            case 'delete':
                $this->deleteProduct();
                break;
            case 'restore':
                $this->restoreProduct();
                break;
            default:
                $_SESSION['_flash_error'] = 'Choose a valid product action.';
                redirect_to('index.php?page=products');
        }
    }

    private function updateProduct()
    {
            $productId = trim($this->postString('product_id'));
            $productName = trim($this->postString('product_name'));
            $categoryId = trim($this->postString('category_id'));
            $supplierId = trim($this->postString('supplier_id'));
            $unitPrice = trim($this->postString('unit_price'));
            $quantityInput = trim($this->postString('quantity'));
            $reorderLevelInput = trim($this->postString('reorder_level'));
            $expiryDateInput = trim($this->postString('expiry_date'));
            $description = trim($this->postString('description'));

            if ($productId === '' || strlen($productId) > 10) {
                $_SESSION['_flash_error'] = 'Choose an existing product to edit.';
                redirect_to('index.php?page=products');
            }
            $existingStatement = $this->conn->prepare(
                'SELECT Product_ID FROM product WHERE Product_ID = ? AND Is_Active = 1 LIMIT 1'
            );
            $existingStatement->bind_param('s', $productId);
            $existingStatement->execute();
            $productExists = $existingStatement->get_result()->num_rows > 0;
            $existingStatement->close();
            if (!$productExists) {
                $_SESSION['_flash_error'] = 'That product no longer exists.';
                redirect_to('index.php?page=products');
            }

            $editUrl = 'index.php?page=products&edit=' . rawurlencode($productId);
            if ($productName === '' || mb_strlen($productName, 'UTF-8') > 100) {
                $_SESSION['_flash_error'] = 'Enter a product name up to 100 characters long.';
                redirect_to($editUrl);
            }
            if ($categoryId === '' || $supplierId === '') {
                $_SESSION['_flash_error'] = 'Choose a category and supplier.';
                redirect_to($editUrl);
            }
            if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $unitPrice) || (float) $unitPrice <= 0) {
                $_SESSION['_flash_error'] = 'Enter a price greater than 0 with up to 2 decimal places.';
                redirect_to($editUrl);
            }
            if (!preg_match('/^\d+$/D', $quantityInput) || strlen($quantityInput) > 10 || (float) $quantityInput > 2147483647) {
                $_SESSION['_flash_error'] = 'Enter a valid whole-number quantity.';
                redirect_to($editUrl);
            }
            if (!preg_match('/^\d+$/D', $reorderLevelInput) || strlen($reorderLevelInput) > 10 || (float) $reorderLevelInput > 2147483647) {
                $_SESSION['_flash_error'] = 'Enter a valid whole-number reorder level.';
                redirect_to($editUrl);
            }
            if (mb_strlen($description, 'UTF-8') > 200) {
                $_SESSION['_flash_error'] = 'The description must be 200 characters or fewer.';
                redirect_to($editUrl);
            }

            $expiryDate = null;
            if ($expiryDateInput !== '') {
                $parsedExpiryDate = DateTime::createFromFormat('!Y-m-d', $expiryDateInput);
                if (
                    !$parsedExpiryDate
                    || $parsedExpiryDate->format('Y-m-d') !== $expiryDateInput
                    || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $expiryDateInput)
                ) {
                    $_SESSION['_flash_error'] = 'Enter a valid expiry date or leave it blank.';
                    redirect_to($editUrl);
                }
                $expiryDate = $expiryDateInput;
            }

            $lockResult = $this->conn->query(
                "SELECT GET_LOCK('fieldstock_operation_id_generation', 5) AS lock_acquired"
            )->fetch_assoc();
            if (!$lockResult || (int) $lockResult['lock_acquired'] !== 1) {
                $_SESSION['_flash_error'] = 'Another stock operation is in progress. Please try again.';
                redirect_to($editUrl);
            }

            $errorMessage = '';
            try {
                $this->conn->begin_transaction();
                $currentStatement = $this->conn->prepare(
                    'SELECT Category_ID, Quantity
                     FROM product
                     WHERE Product_ID = ?
                     FOR UPDATE'
                );
                $currentStatement->bind_param('s', $productId);
                $currentStatement->execute();
                $currentProduct = $currentStatement->get_result()->fetch_assoc();
                $currentStatement->close();

                if (!$currentProduct) {
                    $errorMessage = 'That product no longer exists.';
                } else {
                    $choiceCheck = $this->conn->prepare(
                        "SELECT c.Category_ID
                         FROM categories c
                         INNER JOIN suppliers s ON s.Supplier_ID = ?
                         WHERE c.Category_ID = ?
                           AND (c.Status = 'Active' OR c.Category_ID = ?)
                         LIMIT 1"
                    );
                    $choiceCheck->bind_param('sss', $supplierId, $categoryId, $currentProduct['Category_ID']);
                    $choiceCheck->execute();
                    $choicesAreValid = $choiceCheck->get_result()->num_rows > 0;
                    $choiceCheck->close();

                    if (!$choicesAreValid) {
                        $errorMessage = 'Choose an active category and an existing supplier.';
                    } else {
                        $quantity = (int) $quantityInput;
                        $reorderLevel = (int) $reorderLevelInput;
                        $descriptionValue = $description === '' ? null : $description;
                        $updateStatement = $this->conn->prepare(
                            'UPDATE product
                             SET Product_Name = ?, Category_ID = ?, Supplier_ID = ?, Unit_Price = ?,
                                 Quantity = ?, Reorder_Level = ?, Expiry_Date = ?, Description = ?
                             WHERE Product_ID = ?'
                        );
                        $updateStatement->bind_param(
                            'ssssiisss',
                            $productName,
                            $categoryId,
                            $supplierId,
                            $unitPrice,
                            $quantity,
                            $reorderLevel,
                            $expiryDate,
                            $descriptionValue,
                            $productId
                        );
                        $updateStatement->execute();
                        $updateStatement->close();

                        $quantityDelta = $quantity - (int) $currentProduct['Quantity'];
                        if ($quantityDelta !== 0) {
                            $nextIdResult = $this->conn->query(
                                "SELECT COALESCE(MAX(CAST(SUBSTRING(Transaction_ID, 3) AS UNSIGNED)), 0) + 1 AS next_id
                                 FROM stock_transaction
                                 WHERE Transaction_ID REGEXP '^ST[0-9]+$'"
                            )->fetch_assoc();
                            $nextId = (int) $nextIdResult['next_id'];
                            if ($nextId < 1 || strlen((string) $nextId) > 8) {
                                $errorMessage = 'No more stock transaction IDs are available.';
                            } else {
                                $transactionId = 'ST' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
                                $transactionDate = $this->conn->query('SELECT CURDATE() AS transaction_date')
                                    ->fetch_assoc()['transaction_date'];
                                $userId = $_SESSION['user']['id'];
                                $transactionType = 'ADJUSTMENT';
                                $transactionDescription = 'Product form stock adjustment';
                                $transactionStatement = $this->conn->prepare(
                                    'INSERT INTO stock_transaction
                                     (Transaction_ID, Product_ID, User_ID, Transaction_Type, Quantity, Transaction_Date, Description)
                                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                                );
                                $transactionStatement->bind_param(
                                    'ssssiss',
                                    $transactionId,
                                    $productId,
                                    $userId,
                                    $transactionType,
                                    $quantityDelta,
                                    $transactionDate,
                                    $transactionDescription
                                );
                                $transactionStatement->execute();
                                $transactionStatement->close();
                            }
                        }
                    }
                }

                if ($errorMessage !== '') {
                    $this->conn->rollback();
                } else {
                    $this->conn->commit();
                }
            } catch (Throwable $exception) {
                $this->conn->rollback();
                throw $exception;
            } finally {
                $this->conn->query("SELECT RELEASE_LOCK('fieldstock_operation_id_generation')");
            }

            if ($errorMessage !== '') {
                $_SESSION['_flash_error'] = $errorMessage;
                redirect_to($editUrl);
            }
            $_SESSION['_flash_success'] = 'Product updated successfully.';
            redirect_to('index.php?page=products');
        }

    private function archiveProduct()
    {
            $productId = trim($this->postString('product_id'));
            if ($productId === '' || strlen($productId) > 10) {
                $_SESSION['_flash_error'] = 'Choose an existing product to archive.';
                redirect_to('index.php?page=products');
            }

            $errorMessage = '';
            $this->conn->begin_transaction();
            try {
                $productStatement = $this->conn->prepare(
                    'SELECT Product_ID, Is_Active FROM product WHERE Product_ID = ? FOR UPDATE'
                );
                $productStatement->bind_param('s', $productId);
                $productStatement->execute();
                $product = $productStatement->get_result()->fetch_assoc();
                $productStatement->close();

                if (!$product) {
                    $errorMessage = 'That product no longer exists.';
                } elseif ((int) $product['Is_Active'] !== 1) {
                    $errorMessage = 'That product is already archived.';
                } else {
                    $archiveStatement = $this->conn->prepare(
                        'UPDATE product SET Is_Active = 0 WHERE Product_ID = ? AND Is_Active = 1'
                    );
                    $archiveStatement->bind_param('s', $productId);
                    $archiveStatement->execute();
                    $archiveStatement->close();
                }

                if ($errorMessage !== '') {
                    $this->conn->rollback();
                } else {
                    $this->conn->commit();
                }
            } catch (Throwable $exception) {
                $this->conn->rollback();
                throw $exception;
            }

            if ($errorMessage !== '') {
                $_SESSION['_flash_error'] = $errorMessage;
            } else {
                $_SESSION['_flash_success'] = 'Product archived. Its sales, purchase, and stock history has been preserved.';
            }
            redirect_to('index.php?page=products');
        }

    private function deleteProduct()
    {
        $productId = trim($this->postString('product_id'));
        if ($productId === '' || strlen($productId) > 10) {
            $_SESSION['_flash_error'] = 'Choose an existing product to delete.';
            redirect_to('index.php?page=products');
        }

        $errorMessage = '';
        $successMessage = '';
        $this->conn->begin_transaction();
        try {
            $productStatement = $this->conn->prepare(
                'SELECT Product_ID, Is_Active FROM product WHERE Product_ID = ? FOR UPDATE'
            );
            $productStatement->bind_param('s', $productId);
            $productStatement->execute();
            $product = $productStatement->get_result()->fetch_assoc();
            $productStatement->close();

            if (!$product) {
                $errorMessage = 'That product no longer exists.';
            } elseif ((int) $product['Is_Active'] !== 1) {
                $errorMessage = 'That product is already archived.';
            } else {
                $historyStatement = $this->conn->prepare(
                    'SELECT
                        EXISTS(SELECT 1 FROM sales_details WHERE Product_ID = ?)
                        OR EXISTS(SELECT 1 FROM purchase_details WHERE Product_ID = ?)
                        OR EXISTS(SELECT 1 FROM stock_transaction WHERE Product_ID = ?)
                        AS has_history'
                );
                $historyStatement->bind_param('sss', $productId, $productId, $productId);
                $historyStatement->execute();
                $hasHistory = (int) $historyStatement->get_result()->fetch_assoc()['has_history'] === 1;
                $historyStatement->close();

                if ($hasHistory) {
                    $deleteStatement = $this->conn->prepare(
                        'UPDATE product SET Is_Active = 0 WHERE Product_ID = ? AND Is_Active = 1'
                    );
                    $deleteStatement->bind_param('s', $productId);
                    $deleteStatement->execute();
                    $deleteStatement->close();
                    $successMessage = 'Product archived to preserve its sales, purchase, and stock history.';
                } else {
                    $deleteStatement = $this->conn->prepare(
                        'DELETE FROM product WHERE Product_ID = ? AND Is_Active = 1'
                    );
                    $deleteStatement->bind_param('s', $productId);
                    $deleteStatement->execute();
                    $deleted = $deleteStatement->affected_rows === 1;
                    $deleteStatement->close();

                    if (!$deleted) {
                        $errorMessage = 'That product could not be deleted.';
                    } else {
                        $successMessage = 'Product deleted successfully.';
                    }
                }
            }

            if ($errorMessage !== '') {
                $this->conn->rollback();
            } else {
                $this->conn->commit();
            }
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }

        if ($errorMessage !== '') {
            $_SESSION['_flash_error'] = $errorMessage;
        } else {
            $_SESSION['_flash_success'] = $successMessage;
        }
        redirect_to('index.php?page=products');
    }

    private function restoreProduct()
    {
        $productId = trim($this->postString('product_id'));
        if ($productId === '' || strlen($productId) > 10) {
            $_SESSION['_flash_error'] = 'Choose an archived product to restore.';
            redirect_to('index.php?page=products');
        }

        $statement = $this->conn->prepare(
            'UPDATE product SET Is_Active = 1 WHERE Product_ID = ? AND Is_Active = 0'
        );
        $statement->bind_param('s', $productId);
        $statement->execute();
        $restored = $statement->affected_rows === 1;
        $statement->close();

        if ($restored) {
            $_SESSION['_flash_success'] = 'Product restored successfully.';
        } else {
            $_SESSION['_flash_error'] = 'That product is not archived or no longer exists.';
        }
        redirect_to('index.php?page=products');
    }

    private function createProduct()
    {
        $productName = isset($_POST['product_name']) && is_string($_POST['product_name'])
            ? trim($_POST['product_name'])
            : '';
        $categoryId = isset($_POST['category_id']) && is_string($_POST['category_id'])
            ? trim($_POST['category_id'])
            : '';
        $supplierId = isset($_POST['supplier_id']) && is_string($_POST['supplier_id'])
            ? trim($_POST['supplier_id'])
            : '';
        $unitPrice = isset($_POST['unit_price']) && is_string($_POST['unit_price'])
            ? trim($_POST['unit_price'])
            : '';
        $quantityInput = isset($_POST['quantity']) && is_string($_POST['quantity'])
            ? trim($_POST['quantity'])
            : '';
        $expiryDateInput = isset($_POST['expiry_date']) && is_string($_POST['expiry_date'])
            ? trim($_POST['expiry_date'])
            : '';
        $description = trim($this->postString('description'));
        $reorderLevelInput = $this->postString('reorder_level');

        if ($productName === '' || mb_strlen($productName, 'UTF-8') > 100) {
            $_SESSION['_flash_error'] = 'Enter a product name up to 100 characters long.';
            redirect_to('index.php?page=products');
        }

        if ($categoryId === '' || $supplierId === '') {
            $_SESSION['_flash_error'] = 'Choose a category and supplier.';
            redirect_to('index.php?page=products');
        }

        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $unitPrice) || (float) $unitPrice <= 0) {
            $_SESSION['_flash_error'] = 'Enter a price greater than 0 with up to 2 decimal places.';
            redirect_to('index.php?page=products');
        }

        if (!preg_match('/^\d+$/D', $quantityInput) || strlen($quantityInput) > 10 || (float) $quantityInput > 2147483647) {
            $_SESSION['_flash_error'] = 'Enter a valid whole-number quantity.';
            redirect_to('index.php?page=products');
        }

        if (!preg_match('/^\d+$/D', $reorderLevelInput) || strlen($reorderLevelInput) > 10 || (float) $reorderLevelInput > 2147483647) {
            $_SESSION['_flash_error'] = 'Enter a valid whole-number reorder level.';
            redirect_to('index.php?page=products');
        }

        if (mb_strlen($description, 'UTF-8') > 200) {
            $_SESSION['_flash_error'] = 'The description must be 200 characters or fewer.';
            redirect_to('index.php?page=products');
        }

        $expiryDate = null;
        if ($expiryDateInput !== '') {
            $parsedExpiryDate = DateTime::createFromFormat('!Y-m-d', $expiryDateInput);
            if (
                !$parsedExpiryDate
                || $parsedExpiryDate->format('Y-m-d') !== $expiryDateInput
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $expiryDateInput)
            ) {
                $_SESSION['_flash_error'] = 'Enter a valid expiry date or leave it blank.';
                redirect_to('index.php?page=products');
            }
            $expiryDate = $expiryDateInput;
        }

        $choiceCheck = $this->conn->prepare(
            "SELECT c.Category_ID
             FROM categories c
             INNER JOIN suppliers s ON s.Supplier_ID = ?
             WHERE c.Category_ID = ? AND c.Status = 'Active'
             LIMIT 1"
        );
        $choiceCheck->bind_param('ss', $supplierId, $categoryId);
        $choiceCheck->execute();
        $choicesAreValid = $choiceCheck->get_result()->num_rows > 0;
        $choiceCheck->close();

        if (!$choicesAreValid) {
            $_SESSION['_flash_error'] = 'Choose an active category and an existing supplier.';
            redirect_to('index.php?page=products');
        }

        $lockResult = $this->conn->query(
            "SELECT GET_LOCK('fieldstock_product_id_generation', 5) AS lock_acquired"
        )->fetch_assoc();

        if (!$lockResult || (int) $lockResult['lock_acquired'] !== 1) {
            $_SESSION['_flash_error'] = 'Product setup is busy. Please try again.';
            redirect_to('index.php?page=products');
        }

        try {
            $usedIds = array();
            $existingIds = $this->conn->query(
                "SELECT Product_ID FROM product WHERE Product_ID REGEXP '^P[0-9]+$'"
            );
            while ($existingId = $existingIds->fetch_assoc()) {
                $usedIds[(int) substr($existingId['Product_ID'], 1)] = true;
            }
            $existingIds->free();

            $nextId = 1;
            while ($nextId <= 999999999 && isset($usedIds[$nextId])) {
                $nextId++;
            }

            if ($nextId > 999999999) {
                $_SESSION['_flash_error'] = 'No more product IDs are available.';
            } else {
                $productId = 'P' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
                $quantity = (int) $quantityInput;
                $reorderLevel = (int) $reorderLevelInput;
                $descriptionValue = $description === '' ? null : $description;
                $statement = $this->conn->prepare(
                    'INSERT INTO product
                     (Product_ID, Product_Name, Category_ID, Supplier_ID, Unit_Price, Quantity, Reorder_Level, Expiry_Date, Description)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->bind_param(
                    'sssssiiss',
                    $productId,
                    $productName,
                    $categoryId,
                    $supplierId,
                    $unitPrice,
                    $quantity,
                    $reorderLevel,
                    $expiryDate,
                    $descriptionValue
                );
                $statement->execute();
                $statement->close();
                $_SESSION['_flash_success'] = 'Product added successfully.';
            }
        } finally {
            $this->conn->query("SELECT RELEASE_LOCK('fieldstock_product_id_generation')");
        }

        redirect_to('index.php?page=products');
    }

    private function createCategory()
    {
        $categoryName = isset($_POST['category_name']) && is_string($_POST['category_name'])
            ? trim($_POST['category_name'])
            : '';
        $description = isset($_POST['description']) && is_string($_POST['description'])
            ? trim($_POST['description'])
            : '';

        if ($categoryName === '' || mb_strlen($categoryName, 'UTF-8') > 100) {
            $_SESSION['_flash_error'] = 'Enter a category name up to 100 characters long.';
            redirect_to('index.php?page=categories');
        }

        if (mb_strlen($description, 'UTF-8') > 200) {
            $_SESSION['_flash_error'] = 'The description must be 200 characters or fewer.';
            redirect_to('index.php?page=categories');
        }

        $lockResult = $this->conn->query(
            "SELECT GET_LOCK('fieldstock_category_id_generation', 5) AS lock_acquired"
        )->fetch_assoc();

        if (!$lockResult || (int) $lockResult['lock_acquired'] !== 1) {
            $_SESSION['_flash_error'] = 'Category setup is busy. Please try again.';
            redirect_to('index.php?page=categories');
        }

        try {
            $duplicateCheck = $this->conn->prepare(
                'SELECT Category_ID FROM categories WHERE Category_Name = ? LIMIT 1'
            );
            $duplicateCheck->bind_param('s', $categoryName);
            $duplicateCheck->execute();
            $duplicateFound = $duplicateCheck->get_result()->num_rows > 0;
            $duplicateCheck->close();

            if ($duplicateFound) {
                $_SESSION['_flash_error'] = 'A category with this name already exists.';
            } else {
                $nextIdResult = $this->conn->query(
                    "SELECT COALESCE(MAX(CAST(SUBSTRING(Category_ID, 4) AS UNSIGNED)), 0) + 1 AS next_id
                     FROM categories
                     WHERE Category_ID REGEXP '^CAT[0-9]+$'"
                );
                $nextId = (int) $nextIdResult->fetch_assoc()['next_id'];

                if ($nextId > 9999999) {
                    $_SESSION['_flash_error'] = 'No more category IDs are available.';
                } else {
                    $categoryId = 'CAT' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
                    $status = 'Active';
                    $descriptionValue = $description === '' ? null : $description;
                    $statement = $this->conn->prepare(
                        'INSERT INTO categories (Category_ID, Category_Name, Description, Status)
                         VALUES (?, ?, ?, ?)'
                    );
                    $statement->bind_param('ssss', $categoryId, $categoryName, $descriptionValue, $status);
                    $statement->execute();
                    $statement->close();
                    $_SESSION['_flash_success'] = 'Category added successfully.';
                }
            }
        } finally {
            $this->conn->query("SELECT RELEASE_LOCK('fieldstock_category_id_generation')");
        }

        redirect_to('index.php?page=categories');
    }

    private function updateCategory()
    {
        $categoryId = $this->postString('category_id');
        $categoryName = trim($this->postString('category_name'));
        $description = trim($this->postString('description'));
        $status = $this->postString('status');

        if ($categoryId === '' || strlen($categoryId) > 10 || !$this->categoryExists($categoryId)) {
            $_SESSION['_flash_error'] = 'Choose an existing category to edit.';
            redirect_to('index.php?page=categories');
        }
        if ($categoryName === '' || mb_strlen($categoryName, 'UTF-8') > 100) {
            $_SESSION['_flash_error'] = 'Enter a category name up to 100 characters long.';
            redirect_to('index.php?page=categories&edit=' . rawurlencode($categoryId));
        }
        if (mb_strlen($description, 'UTF-8') > 200) {
            $_SESSION['_flash_error'] = 'The description must be 200 characters or fewer.';
            redirect_to('index.php?page=categories&edit=' . rawurlencode($categoryId));
        }
        if (!in_array($status, array('Active', 'Inactive'), true)) {
            $_SESSION['_flash_error'] = 'Choose Active or Inactive for the category status.';
            redirect_to('index.php?page=categories&edit=' . rawurlencode($categoryId));
        }

        $duplicateCheck = $this->conn->prepare(
            'SELECT Category_ID FROM categories
             WHERE Category_Name = ? AND Category_ID <> ?
             LIMIT 1'
        );
        $duplicateCheck->bind_param('ss', $categoryName, $categoryId);
        $duplicateCheck->execute();
        $duplicateFound = $duplicateCheck->get_result()->num_rows > 0;
        $duplicateCheck->close();
        if ($duplicateFound) {
            $_SESSION['_flash_error'] = 'A category with this name already exists.';
            redirect_to('index.php?page=categories&edit=' . rawurlencode($categoryId));
        }

        $statement = $this->conn->prepare(
            'UPDATE categories
             SET Category_Name = ?, Description = ?, Status = ?
             WHERE Category_ID = ?'
        );
        $descriptionValue = $description === '' ? null : $description;
        $statement->bind_param('ssss', $categoryName, $descriptionValue, $status, $categoryId);
        $statement->execute();
        $statement->close();
        $_SESSION['_flash_success'] = 'Category updated successfully.';
        redirect_to('index.php?page=categories');
    }

    private function deleteCategory()
    {
        $categoryId = $this->postString('category_id');
        if ($categoryId === '' || strlen($categoryId) > 10) {
            $_SESSION['_flash_error'] = 'Choose an existing category to delete.';
            redirect_to('index.php?page=categories');
        }

        $errorMessage = '';
        $this->conn->begin_transaction();
        try {
            $categoryStatement = $this->conn->prepare(
                'SELECT Category_ID FROM categories WHERE Category_ID = ? FOR UPDATE'
            );
            $categoryStatement->bind_param('s', $categoryId);
            $categoryStatement->execute();
            $categoryExists = $categoryStatement->get_result()->num_rows > 0;
            $categoryStatement->close();

            if (!$categoryExists) {
                $errorMessage = 'That category no longer exists.';
            } else {
                $productStatement = $this->conn->prepare(
                    'SELECT Product_ID FROM product WHERE Category_ID = ? FOR UPDATE'
                );
                $productStatement->bind_param('s', $categoryId);
                $productStatement->execute();
                $hasProducts = $productStatement->get_result()->num_rows > 0;
                $productStatement->close();

                if ($hasProducts) {
                    $errorMessage = 'This category cannot be deleted while products are assigned to it.';
                } else {
                    $statement = $this->conn->prepare('DELETE FROM categories WHERE Category_ID = ?');
                    $statement->bind_param('s', $categoryId);
                    $statement->execute();
                    $statement->close();
                }
            }

            if ($errorMessage !== '') {
                $this->conn->rollback();
            } else {
                $this->conn->commit();
            }
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }

        if ($errorMessage !== '') {
            $_SESSION['_flash_error'] = $errorMessage;
        } else {
            $_SESSION['_flash_success'] = 'Category deleted successfully.';
        }
        redirect_to('index.php?page=categories');
    }

    private function categoryExists($categoryId)
    {
        $statement = $this->conn->prepare(
            'SELECT Category_ID FROM categories WHERE Category_ID = ? LIMIT 1'
        );
        $statement->bind_param('s', $categoryId);
        $statement->execute();
        $exists = $statement->get_result()->num_rows > 0;
        $statement->close();
        return $exists;
    }

    private function postString($key)
    {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    }
}