<?php

class AuthController
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function showLogin()
    {
        if (isset($_SESSION['user']['id'])) {
            redirect_to('index.php?page=dashboard');
        }

        $result = $this->conn->query('SELECT User_ID FROM users LIMIT 1');
        $hasUsers = $result->num_rows > 0;
        $canSetup = !$hasUsers && $this->isLocalRequest();
        $error = isset($_SESSION['_flash_error']) ? $_SESSION['_flash_error'] : '';
        unset($_SESSION['_flash_error']);
        $csrfToken = csrf_token();

        require dirname(__DIR__) . '/views/pages/00_login.php';
    }

    public function login()
    {
        if (isset($_SESSION['user']['id'])) {
            redirect_to('index.php?page=dashboard');
        }

        if (!csrf_is_valid()) {
            $_SESSION['_flash_error'] = 'Your sign-in form expired. Please try again.';
            redirect_to('index.php');
        }

        $username = isset($_POST['username']) && is_string($_POST['username'])
            ? trim($_POST['username'])
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';

        if ($username === '' || $password === '') {
            $_SESSION['_flash_error'] = 'Enter your username and password.';
            redirect_to('index.php');
        }

        $statement = $this->conn->prepare(
            'SELECT User_ID, Username, Full_Name, Password, Role, Status
             FROM users
             WHERE Username = ? OR Email = ?
             LIMIT 1'
        );
        $statement->bind_param('ss', $username, $username);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        $statement->close();

        if (!$user) {
            $_SESSION['_flash_error'] = 'The username or password is incorrect.';
            redirect_to('index.php');
        }

        if ($user['Status'] !== 'Active') {
            $_SESSION['_flash_error'] = 'This account is inactive. Contact an administrator.';
            redirect_to('index.php');
        }

        $passwordValid = password_verify($password, $user['Password']);
        if (!$passwordValid && password_get_info($user['Password'])['algo'] === null) {
            $passwordValid = hash_equals($user['Password'], $password);

            if ($passwordValid) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $upgrade = $this->conn->prepare(
                    'UPDATE users SET Password = ? WHERE User_ID = ?'
                );
                $upgrade->bind_param('ss', $passwordHash, $user['User_ID']);
                $upgrade->execute();
                $upgrade->close();
            }
        }

        if (!$passwordValid) {
            $_SESSION['_flash_error'] = 'The username or password is incorrect.';
            redirect_to('index.php');
        }

        session_regenerate_id(true);
        $_SESSION['user'] = array(
            'id' => $user['User_ID'],
            'username' => $user['Username'],
            'full_name' => $user['Full_Name'],
            'role' => $user['Role']
        );
        $_SESSION['_flash_success'] = 'Login completed successfully.';

        redirect_to('index.php?page=dashboard');
    }

    public function showSetup()
    {
        if (isset($_SESSION['user']['id'])) {
            redirect_to('index.php?page=dashboard');
        }

        if ($this->hasUsers() || !$this->isLocalRequest()) {
            redirect_to('index.php');
        }

        $error = isset($_SESSION['_flash_error']) ? $_SESSION['_flash_error'] : '';
        unset($_SESSION['_flash_error']);
        $csrfToken = csrf_token();

        require dirname(__DIR__) . '/views/auth/setup.php';
    }

    public function createFirstUser()
    {
        if (isset($_SESSION['user']['id'])) {
            redirect_to('index.php?page=dashboard');
        }

        if (!$this->isLocalRequest()) {
            http_response_code(404);
            echo 'Not found.';
            return;
        }

        if (!csrf_is_valid()) {
            $_SESSION['_flash_error'] = 'Your setup form expired. Please try again.';
            redirect_to('index.php?page=setup');
        }

        $fullName = isset($_POST['full_name']) && is_string($_POST['full_name'])
            ? trim($_POST['full_name'])
            : '';
        $username = isset($_POST['username']) && is_string($_POST['username'])
            ? trim($_POST['username'])
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';

        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 100) {
            $_SESSION['_flash_error'] = 'Enter your name (up to 100 characters).';
            redirect_to('index.php?page=setup');
        }

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $_SESSION['_flash_error'] = 'Choose a username with 3-50 letters, numbers, dots, underscores or hyphens.';
            redirect_to('index.php?page=setup');
        }

        if (strlen($password) < 12 || strlen($password) > 72) {
            $_SESSION['_flash_error'] = 'Use a password between 12 and 72 characters.';
            redirect_to('index.php?page=setup');
        }

        $lockResult = $this->conn->query(
            "SELECT GET_LOCK('fieldstock_first_user_setup', 5) AS lock_acquired"
        )->fetch_assoc();

        if (!$lockResult || (int) $lockResult['lock_acquired'] !== 1) {
            $_SESSION['_flash_error'] = 'Setup is busy. Please try again.';
            redirect_to('index.php?page=setup');
        }

        $createdUser = null;
        try {
            if (!$this->hasUsers()) {
                $userId = strtoupper(bin2hex(random_bytes(5)));
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $statement = $this->conn->prepare(
                    "INSERT INTO users (User_ID, Username, Full_Name, Password, Role) VALUES (?, ?, ?, ?, 'Admin')"
                );
                $statement->bind_param('ssss', $userId, $username, $fullName, $passwordHash);
                $statement->execute();
                $createdUser = array(
                    'id' => $userId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'role' => 'Admin'
                );
                $statement->close();
            }
        } finally {
            $this->conn->query("SELECT RELEASE_LOCK('fieldstock_first_user_setup')");
        }

        if (!$createdUser) {
            redirect_to('index.php');
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $createdUser;
        redirect_to('index.php?page=dashboard');
    }

    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            echo 'Method not allowed.';
            return;
        }

        if (!csrf_is_valid()) {
            http_response_code(403);
            echo 'The sign-out request could not be verified. Reload the dashboard and try again.';
            return;
        }

        $_SESSION = array();
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', array(
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => 'Lax'
        ));
        session_destroy();

        redirect_to('index.php');
    }

    private function hasUsers()
    {
        $result = $this->conn->query('SELECT User_ID FROM users LIMIT 1');
        return $result->num_rows > 0;
    }

    private function isLocalRequest()
    {
        return isset($_SERVER['REMOTE_ADDR'])
            && in_array($_SERVER['REMOTE_ADDR'], array('127.0.0.1', '::1'), true);
    }
}