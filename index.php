<?php

try {
    require_once __DIR__ . '/app/bootstrap.php';
    require_once __DIR__ . '/app/controllers/AuthController.php';
    require_once __DIR__ . '/app/controllers/ShopController.php';
    require_once __DIR__ . '/app/controllers/SupplierController.php';
    require_once __DIR__ . '/app/controllers/OperationsController.php';
    require_once __DIR__ . '/app/controllers/ReportController.php';
    require_once __DIR__ . '/app/controllers/UserController.php';

    $authController = new AuthController($conn);
    $shopController = new ShopController($conn);
    $supplierController = new SupplierController($conn);
    $operationsController = new OperationsController($conn);
    $reportController = new ReportController($conn);
    $userController = new UserController($conn);
    $page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'login';
    $action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';

    if ($action === 'logout') {
        $authController->logout();
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        switch ($page) {
            case 'login':
                $authController->login();
                break;
            case 'setup':
                $authController->createFirstUser();
                break;
            case 'categories':
                require_user();
                $shopController->handleCategoryPost();
                break;
            case 'products':
                require_user();
                $shopController->handleProductPost();
                break;
            case 'suppliers':
                require_user();
                $supplierController->handlePost();
                break;
            case 'purchases':
                require_user();
                $operationsController->createPurchase();
                break;
            case 'sales':
                require_user();
                $operationsController->createSale();
                break;
            case 'payments':
                require_user();
                $operationsController->createPayment();
                break;
            case 'stock':
                require_user();
                $operationsController->adjustStock();
                break;
            case 'users':
                require_role(array('Admin'));
                $userController->handlePost();
                break;
            default:
                http_response_code(405);
                header('Allow: GET, POST');
                echo 'Method not allowed.';
                exit;
        }
    }

    switch ($page) {
        case 'login':
            $authController->showLogin();
            break;
        case 'setup':
            $authController->showSetup();
            break;
        case 'dashboard':
            require_user();
            $shopController->dashboard();
            break;
        case 'categories':
            require_user();
            $shopController->categories();
            break;
        case 'products':
            require_user();
            $shopController->products();
            break;
        case 'suppliers':
            require_user();
            $supplierController->index();
            break;
        case 'purchases':
            require_user();
            $operationsController->purchases();
            break;
        case 'sales':
            require_user();
            $operationsController->sales();
            break;
        case 'payments':
            require_user();
            $operationsController->payments();
            break;
        case 'stock':
            require_user();
            $operationsController->stock();
            break;
        case 'reports':
            require_user();
            $reportController->index();
            break;
        case 'users':
            require_role(array('Admin'));
            $userController->index();
            break;
        default:
            http_response_code(404);
            echo 'Page not found.';
    }
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database setup required - Fieldstock</title>
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body class="database-error-page">
        <main class="database-error-card">
            <p class="store-access">Fieldstock setup</p>
            <h1>Database setup required</h1>
            <p>Start MySQL in XAMPP and import <code>database/schema.sql</code> using phpMyAdmin, then reload this page.</p>
        </main>
    </body>
    </html>
    <?php
}
