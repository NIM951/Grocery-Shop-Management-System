<?php

class UserController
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
        $editingUserId = isset($_GET['edit']) && is_string($_GET['edit']) ? $_GET['edit'] : '';
        $editingUser = null;

        if ($editingUserId !== '') {
            $editStatement = $this->conn->prepare(
                'SELECT User_ID, Username, Full_Name, Email, Role, Contact_Number, Status
                 FROM users
                 WHERE User_ID = ?
                 LIMIT 1'
            );
            $editStatement->bind_param('s', $editingUserId);
            $editStatement->execute();
            $editingUser = $editStatement->get_result()->fetch_assoc();
            $editStatement->close();
        }

        $searchPattern = '%' . $search . '%';
        $listStatement = $this->conn->prepare(
            'SELECT User_ID, Username, Full_Name, Email, Role, Contact_Number, Status
             FROM users
             WHERE User_ID LIKE ? OR Username LIKE ? OR Full_Name LIKE ? OR Email LIKE ?
                OR Role LIKE ? OR Contact_Number LIKE ? OR Status LIKE ?
             ORDER BY Full_Name, Username'
        );
        $listStatement->bind_param(
            'sssssss',
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern
        );
        $listStatement->execute();
        $result = $listStatement->get_result();
        $users = array();
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $listStatement->close();

        $currentUserId = (string) $user['id'];

        ob_start();
        require dirname(__DIR__) . '/views/pages/users.php';
        $content = ob_get_clean();
        $title = 'User management';
        $activePage = 'users';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    public function handlePost()
    {
        if (!csrf_is_valid()) {
            $_SESSION['_flash_error'] = 'Your user form expired. Please try again.';
            redirect_to('index.php?page=users');
        }

        $action = isset($_POST['user_action']) && is_string($_POST['user_action'])
            ? $_POST['user_action']
            : '';

        switch ($action) {
            case 'create':
                $this->createUser();
                break;
            case 'edit':
                $this->editUser();
                break;
            case 'status':
                $this->changeStatus();
                break;
            case 'delete':
                $this->deleteUser();
                break;
            default:
                $_SESSION['_flash_error'] = 'Choose a valid user action.';
                redirect_to('index.php?page=users');
        }
    }

    private function createUser()
    {
        $data = $this->readUserFields();
        $password = $this->postString('password');
        $error = $this->validateUserFields($data);
        if ($error !== '') {
            $_SESSION['_flash_error'] = $error;
            redirect_to('index.php?page=users');
        }

        $passwordError = $this->validatePassword($password, true);
        if ($passwordError !== '') {
            $_SESSION['_flash_error'] = $passwordError;
            redirect_to('index.php?page=users');
        }

        if ($this->usernameExists($data['username'], '')) {
            $_SESSION['_flash_error'] = 'A user with this username already exists.';
            redirect_to('index.php?page=users');
        }

        $lockResult = $this->conn->query(
            "SELECT GET_LOCK('fieldstock_user_id_generation', 5) AS lock_acquired"
        )->fetch_assoc();
        if (!$lockResult || (int) $lockResult['lock_acquired'] !== 1) {
            $_SESSION['_flash_error'] = 'User setup is busy. Please try again.';
            redirect_to('index.php?page=users');
        }

        try {
            $nextIdResult = $this->conn->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING(User_ID, 2) AS UNSIGNED)), 0) + 1 AS next_id
                 FROM users
                 WHERE User_ID REGEXP '^U[0-9]+$'"
            );
            $nextId = (int) $nextIdResult->fetch_assoc()['next_id'];

            if ($nextId > 999999999) {
                $_SESSION['_flash_error'] = 'No more user IDs are available.';
            } else {
                $userId = 'U' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $status = 'Active';
                $statement = $this->conn->prepare(
                    'INSERT INTO users (User_ID, Username, Password, Full_Name, Email, Role, Contact_Number, Status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->bind_param(
                    'ssssssss',
                    $userId,
                    $data['username'],
                    $hashedPassword,
                    $data['full_name'],
                    $data['email'],
                    $data['role'],
                    $data['contact_number'],
                    $status
                );
                $statement->execute();
                $statement->close();
                $_SESSION['_flash_success'] = 'User added successfully.';
            }
        } finally {
            $this->conn->query("SELECT RELEASE_LOCK('fieldstock_user_id_generation')");
        }

        redirect_to('index.php?page=users');
    }

    private function editUser()
    {
        $userId = $this->postString('user_id');
        $data = $this->readUserFields();
        $password = $this->postString('password');

        if ($userId === '' || mb_strlen($userId, 'UTF-8') > 10 || !$this->userExists($userId)) {
            $_SESSION['_flash_error'] = 'Choose an existing user to edit.';
            redirect_to('index.php?page=users');
        }

        $error = $this->validateUserFields($data);
        if ($error !== '') {
            $_SESSION['_flash_error'] = $error;
            redirect_to('index.php?page=users&edit=' . rawurlencode($userId));
        }

        if ($password !== '') {
            $passwordError = $this->validatePassword($password, false);
            if ($passwordError !== '') {
                $_SESSION['_flash_error'] = $passwordError;
                redirect_to('index.php?page=users&edit=' . rawurlencode($userId));
            }
        }

        if ($this->usernameExists($data['username'], $userId)) {
            $_SESSION['_flash_error'] = 'A user with this username already exists.';
            redirect_to('index.php?page=users&edit=' . rawurlencode($userId));
        }

        if ($password === '') {
            $statement = $this->conn->prepare(
                'UPDATE users
                 SET Username = ?, Full_Name = ?, Email = ?, Role = ?, Contact_Number = ?
                 WHERE User_ID = ?'
            );
            $statement->bind_param(
                'ssssss',
                $data['username'],
                $data['full_name'],
                $data['email'],
                $data['role'],
                $data['contact_number'],
                $userId
            );
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $statement = $this->conn->prepare(
                'UPDATE users
                 SET Username = ?, Password = ?, Full_Name = ?, Email = ?, Role = ?, Contact_Number = ?
                 WHERE User_ID = ?'
            );
            $statement->bind_param(
                'sssssss',
                $data['username'],
                $hashedPassword,
                $data['full_name'],
                $data['email'],
                $data['role'],
                $data['contact_number'],
                $userId
            );
        }
        $statement->execute();
        $statement->close();
        $_SESSION['_flash_success'] = 'User updated successfully.';
        redirect_to('index.php?page=users');
    }

    private function changeStatus()
    {
        $userId = $this->postString('user_id');
        $status = $this->postString('status');

        if ($userId === '' || !in_array($status, array('Active', 'Inactive'), true) || !$this->userExists($userId)) {
            $_SESSION['_flash_error'] = 'Choose a valid user and status.';
            redirect_to('index.php?page=users');
        }

        if (
            $status === 'Inactive'
            && isset($_SESSION['user']['id'])
            && (string) $_SESSION['user']['id'] === $userId
        ) {
            $_SESSION['_flash_error'] = 'You cannot deactivate your own account.';
            redirect_to('index.php?page=users');
        }

        $statement = $this->conn->prepare('UPDATE users SET Status = ? WHERE User_ID = ?');
        $statement->bind_param('ss', $status, $userId);
        $statement->execute();
        $statement->close();
        $_SESSION['_flash_success'] = 'User status updated.';
        redirect_to('index.php?page=users');
    }

    private function deleteUser()
    {
        $userId = $this->postString('user_id');

        if ($userId === '' || !$this->userExists($userId)) {
            $_SESSION['_flash_error'] = 'Choose an existing user to delete.';
            redirect_to('index.php?page=users');
        }

        if (isset($_SESSION['user']['id']) && (string) $_SESSION['user']['id'] === $userId) {
            $_SESSION['_flash_error'] = 'You cannot delete your own account.';
            redirect_to('index.php?page=users');
        }

        $referenceCheck = $this->conn->prepare(
            'SELECT EXISTS(SELECT 1 FROM purchases WHERE User_ID = ?)
                    OR EXISTS(SELECT 1 FROM sale WHERE User_ID = ?)
                    OR EXISTS(SELECT 1 FROM stock_transaction WHERE User_ID = ?) AS has_references'
        );
        $referenceCheck->bind_param('sss', $userId, $userId, $userId);
        $referenceCheck->execute();
        $hasReferences = (int) $referenceCheck->get_result()->fetch_assoc()['has_references'] === 1;
        $referenceCheck->close();

        if ($hasReferences) {
            $_SESSION['_flash_error'] = 'This user cannot be deleted because transactions refer to the account.';
            redirect_to('index.php?page=users');
        }

        $statement = $this->conn->prepare('DELETE FROM users WHERE User_ID = ?');
        $statement->bind_param('s', $userId);
        $statement->execute();
        $statement->close();
        $_SESSION['_flash_success'] = 'User deleted successfully.';
        redirect_to('index.php?page=users');
    }

    private function readUserFields()
    {
        $email = trim($this->postString('email'));
        $contactNumber = trim($this->postString('contact_number'));

        return array(
            'username' => trim($this->postString('username')),
            'full_name' => trim($this->postString('full_name')),
            'email' => $email === '' ? null : $email,
            'role' => trim($this->postString('role')),
            'contact_number' => $contactNumber === '' ? null : $contactNumber,
        );
    }

    private function validateUserFields($data)
    {
        if (
            !preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $data['username'])
            || mb_strlen($data['username'], 'UTF-8') > 50
        ) {
            return 'Username must be 3 to 50 characters using letters, numbers, dots, underscores, or hyphens.';
        }

        if ($data['full_name'] === '' || mb_strlen($data['full_name'], 'UTF-8') > 100) {
            return 'Enter a full name up to 100 characters long.';
        }

        if ($data['email'] !== null) {
            if (mb_strlen($data['email'], 'UTF-8') > 100 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
                return 'Enter a valid email address up to 100 characters long, or leave it blank.';
            }
        }

        if ($data['contact_number'] !== null && mb_strlen($data['contact_number'], 'UTF-8') > 15) {
            return 'Contact number must be 15 characters or fewer.';
        }

        if (!in_array($data['role'], array('Admin', 'Manager', 'Cashier'), true)) {
            return 'Choose Admin, Manager, or Cashier as the role.';
        }

        return '';
    }

    private function validatePassword($password, $required)
    {
        if ($password === '' && !$required) {
            return '';
        }

        $length = mb_strlen($password, 'UTF-8');
        if ($length < 12 || $length > 72 || strlen($password) > 72) {
            return 'Password must be 12 to 72 characters long.';
        }

        return '';
    }

    private function usernameExists($username, $exceptUserId)
    {
        if ($exceptUserId === '') {
            $statement = $this->conn->prepare('SELECT User_ID FROM users WHERE Username = ? LIMIT 1');
            $statement->bind_param('s', $username);
        } else {
            $statement = $this->conn->prepare(
                'SELECT User_ID FROM users WHERE Username = ? AND User_ID <> ? LIMIT 1'
            );
            $statement->bind_param('ss', $username, $exceptUserId);
        }
        $statement->execute();
        $exists = $statement->get_result()->num_rows > 0;
        $statement->close();

        return $exists;
    }

    private function userExists($userId)
    {
        $statement = $this->conn->prepare('SELECT User_ID FROM users WHERE User_ID = ? LIMIT 1');
        $statement->bind_param('s', $userId);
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
