<?php

class SupplierController
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function index()
    {
        $user = $_SESSION['user'];
        $success = isset($_SESSION['_flash_success']) ? $_SESSION['_flash_success'] : '';
        $error = isset($_SESSION['_flash_error']) ? $_SESSION['_flash_error'] : '';
        unset($_SESSION['_flash_success'], $_SESSION['_flash_error']);
        $csrfToken = csrf_token();
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $editingSupplierId = isset($_GET['edit']) && is_string($_GET['edit']) ? $_GET['edit'] : '';
        $editingSupplier = null;

        if ($editingSupplierId !== '') {
            $editStatement = $this->conn->prepare(
                'SELECT Supplier_ID, Supplier_Name, Contact_Number, Email, Address
                 FROM suppliers
                 WHERE Supplier_ID = ?
                 LIMIT 1'
            );
            $editStatement->bind_param('s', $editingSupplierId);
            $editStatement->execute();
            $editingSupplier = $editStatement->get_result()->fetch_assoc();
            $editStatement->close();
        }

        $searchPattern = '%' . $search . '%';
        $listStatement = $this->conn->prepare(
            'SELECT s.Supplier_ID, s.Supplier_Name, s.Contact_Number, s.Email, s.Address,
                    COUNT(DISTINCT p.Product_ID) AS Product_Count
             FROM suppliers s
            LEFT JOIN product p ON p.Supplier_ID = s.Supplier_ID AND p.Is_Active = 1
             WHERE s.Supplier_ID LIKE ? OR s.Supplier_Name LIKE ? OR s.Contact_Number LIKE ?
                OR s.Email LIKE ? OR s.Address LIKE ?
             GROUP BY s.Supplier_ID, s.Supplier_Name, s.Contact_Number, s.Email, s.Address
             ORDER BY s.Supplier_Name, s.Supplier_ID'
        );
        $listStatement->bind_param(
            'sssss',
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern
        );
        $listStatement->execute();
        $result = $listStatement->get_result();
        $suppliers = array();
        while ($row = $result->fetch_assoc()) {
            $suppliers[] = $row;
        }
        $listStatement->close();

        $productResult = $this->conn->query(
            'SELECT Supplier_ID, Product_ID, Product_Name, Quantity, Reorder_Level
             FROM product
            WHERE Supplier_ID IS NOT NULL AND Is_Active = 1
             ORDER BY Product_Name'
        );
        $productsBySupplier = array();
        while ($product = $productResult->fetch_assoc()) {
            if (!isset($productsBySupplier[$product['Supplier_ID']])) {
                $productsBySupplier[$product['Supplier_ID']] = array();
            }
            $productsBySupplier[$product['Supplier_ID']][] = $product;
        }

        ob_start();
        require dirname(__DIR__) . '/views/pages/suppliers.php';
        $content = ob_get_clean();
        $title = 'Suppliers';
        $activePage = 'suppliers';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    public function handlePost()
    {
        if (!csrf_is_valid()) {
            $_SESSION['_flash_error'] = 'Your supplier form expired. Please try again.';
            redirect_to('index.php?page=suppliers');
        }

        $action = isset($_POST['supplier_action']) && is_string($_POST['supplier_action'])
            ? $_POST['supplier_action']
            : '';

        switch ($action) {
            case 'create':
                $this->createSupplier();
                break;
            case 'edit':
                $this->editSupplier();
                break;
            case 'delete':
                $this->deleteSupplier();
                break;
            default:
                $_SESSION['_flash_error'] = 'Choose a valid supplier action.';
                redirect_to('index.php?page=suppliers');
        }
    }

    private function createSupplier()
    {
        $data = $this->readSupplierFields();
        $error = $this->validateSupplierFields($data);
        if ($error !== '') {
            $_SESSION['_flash_error'] = $error;
            redirect_to('index.php?page=suppliers');
        }

        $lockResult = $this->conn->query(
            "SELECT GET_LOCK('fieldstock_supplier_id_generation', 5) AS lock_acquired"
        )->fetch_assoc();
        if (!$lockResult || (int) $lockResult['lock_acquired'] !== 1) {
            $_SESSION['_flash_error'] = 'Supplier setup is busy. Please try again.';
            redirect_to('index.php?page=suppliers');
        }

        try {
            $nextIdResult = $this->conn->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING(Supplier_ID, 4) AS UNSIGNED)), 0) + 1 AS next_id
                 FROM suppliers
                 WHERE Supplier_ID REGEXP '^SUP[0-9]+$'"
            );
            $nextId = (int) $nextIdResult->fetch_assoc()['next_id'];

            if ($nextId > 9999999) {
                $_SESSION['_flash_error'] = 'No more supplier IDs are available.';
            } else {
                $supplierId = 'SUP' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
                $statement = $this->conn->prepare(
                    'INSERT INTO suppliers (Supplier_ID, Supplier_Name, Contact_Number, Email, Address)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $statement->bind_param(
                    'sssss',
                    $supplierId,
                    $data['name'],
                    $data['contact_number'],
                    $data['email'],
                    $data['address']
                );
                $statement->execute();
                $statement->close();
                $_SESSION['_flash_success'] = 'Supplier added successfully.';
            }
        } finally {
            $this->conn->query("SELECT RELEASE_LOCK('fieldstock_supplier_id_generation')");
        }

        redirect_to('index.php?page=suppliers');
    }

    private function editSupplier()
    {
        $supplierId = $this->postString('supplier_id');
        $data = $this->readSupplierFields();
        $error = $this->validateSupplierFields($data);

        if ($supplierId === '' || mb_strlen($supplierId, 'UTF-8') > 10 || !$this->supplierExists($supplierId)) {
            $_SESSION['_flash_error'] = 'Choose an existing supplier to edit.';
            redirect_to('index.php?page=suppliers');
        }

        if ($error !== '') {
            $_SESSION['_flash_error'] = $error;
            redirect_to('index.php?page=suppliers&edit=' . rawurlencode($supplierId));
        }

        $statement = $this->conn->prepare(
            'UPDATE suppliers
             SET Supplier_Name = ?, Contact_Number = ?, Email = ?, Address = ?
             WHERE Supplier_ID = ?'
        );
        $statement->bind_param(
            'sssss',
            $data['name'],
            $data['contact_number'],
            $data['email'],
            $data['address'],
            $supplierId
        );
        $statement->execute();
        $statement->close();
        $_SESSION['_flash_success'] = 'Supplier updated successfully.';
        redirect_to('index.php?page=suppliers');
    }

    private function deleteSupplier()
    {
        $supplierId = $this->postString('supplier_id');
        if ($supplierId === '' || mb_strlen($supplierId, 'UTF-8') > 10 || !$this->supplierExists($supplierId)) {
            $_SESSION['_flash_error'] = 'Choose an existing supplier to delete.';
            redirect_to('index.php?page=suppliers');
        }

        $referenceCheck = $this->conn->prepare(
            'SELECT EXISTS(SELECT 1 FROM product WHERE Supplier_ID = ?)
                    OR EXISTS(SELECT 1 FROM purchases WHERE Supplier_ID = ?) AS has_references'
        );
        $referenceCheck->bind_param('ss', $supplierId, $supplierId);
        $referenceCheck->execute();
        $hasReferences = (int) $referenceCheck->get_result()->fetch_assoc()['has_references'] === 1;
        $referenceCheck->close();

        if ($hasReferences) {
            $_SESSION['_flash_error'] = 'This supplier cannot be deleted because products or purchase history refer to it.';
            redirect_to('index.php?page=suppliers');
        }

        $statement = $this->conn->prepare('DELETE FROM suppliers WHERE Supplier_ID = ?');
        $statement->bind_param('s', $supplierId);
        $statement->execute();
        $statement->close();
        $_SESSION['_flash_success'] = 'Supplier deleted successfully.';
        redirect_to('index.php?page=suppliers');
    }

    private function readSupplierFields()
    {
        $contactNumber = trim($this->postString('contact_number'));
        $email = trim($this->postString('email'));
        $address = trim($this->postString('address'));

        return array(
            'name' => trim($this->postString('supplier_name')),
            'contact_number' => $contactNumber === '' ? null : $contactNumber,
            'email' => $email === '' ? null : $email,
            'address' => $address === '' ? null : $address,
        );
    }

    private function validateSupplierFields($data)
    {
        if ($data['name'] === '' || mb_strlen($data['name'], 'UTF-8') > 100) {
            return 'Enter a supplier name up to 100 characters long.';
        }

        if ($data['contact_number'] !== null && mb_strlen($data['contact_number'], 'UTF-8') > 15) {
            return 'Contact number must be 15 characters or fewer.';
        }

        if ($data['email'] !== null) {
            if (mb_strlen($data['email'], 'UTF-8') > 100 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
                return 'Enter a valid email address up to 100 characters long, or leave it blank.';
            }
        }

        if ($data['address'] !== null && mb_strlen($data['address'], 'UTF-8') > 200) {
            return 'Address must be 200 characters or fewer.';
        }

        return '';
    }

    private function supplierExists($supplierId)
    {
        $statement = $this->conn->prepare('SELECT Supplier_ID FROM suppliers WHERE Supplier_ID = ? LIMIT 1');
        $statement->bind_param('s', $supplierId);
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
