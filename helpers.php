<?php

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_to($location)
{
    header('Location: ' . $location);
    exit;
}

function csrf_token()
{
    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_is_valid()
{
    return isset($_POST['_csrf_token'], $_SESSION['_csrf_token'])
        && is_string($_POST['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $_POST['_csrf_token']);
}

function require_user()
{
    if (!isset($_SESSION['user']['id']) || !is_string($_SESSION['user']['id'])) {
        redirect_to('index.php');
    }

    global $conn;
    $userId = $_SESSION['user']['id'];
    $statement = $conn->prepare(
        'SELECT Username, Full_Name, Role, Status
         FROM users
         WHERE User_ID = ?
         LIMIT 1'
    );
    $statement->bind_param('s', $userId);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$user || $user['Status'] !== 'Active') {
        $_SESSION = array('_flash_error' => 'Your account is no longer active. Please sign in again.');
        session_regenerate_id(true);
        redirect_to('index.php');
    }

    $_SESSION['user'] = array(
        'id' => $userId,
        'username' => $user['Username'],
        'full_name' => $user['Full_Name'],
        'role' => $user['Role']
    );
}

function require_role($allowedRoles)
{
    require_user();

    if (!is_array($allowedRoles) || !in_array($_SESSION['user']['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo 'You do not have permission to access this page.';
        exit;
    }
}