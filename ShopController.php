<?php

class ShopController
{
    public function dashboard()
    {
        $user = $_SESSION['user'];

        ob_start();
        require dirname(__DIR__) . '/views/pages/dashboard.php';
        $content = ob_get_clean();
        $title = 'Dashboard';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }
}