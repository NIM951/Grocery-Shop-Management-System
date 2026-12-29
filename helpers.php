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
    if (!isset($_SESSION['user']['id'])) {
        redirect_to('index.php');
    }

}