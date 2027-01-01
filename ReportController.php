<?php

class ReportController
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function index()
    {
        $user = $_SESSION['user'];
        $reportTypes = array(
            'sales' => 'Sales history',
            'daily_sales' => 'Daily sales',
            'weekly_sales' => 'Weekly sales',
            'monthly_sales' => 'Monthly sales',
            'purchases' => 'Purchase history',
            'stock' => 'Current stock',
            'low_stock' => 'Low stock',
            'expiry' => 'Expiring products',
            'best_selling' => 'Best-selling products',
            'stock_movements' => 'Stock movements'
        );
        $type = isset($_GET['type']) && is_string($_GET['type']) && isset($reportTypes[$_GET['type']])
            ? $_GET['type']
            : 'sales';
        $from = isset($_GET['from']) && is_string($_GET['from']) ? $_GET['from'] : date('Y-m-01');
        $to = isset($_GET['to']) && is_string($_GET['to']) ? $_GET['to'] : date('Y-m-d');
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $error = '';
        $rows = array();
        $columns = array();
        $salesCharts = array();

        if (!$this->validDate($from) || !$this->validDate($to) || $from > $to) {
            $error = 'Choose a valid date range.';
        } elseif (mb_strlen($search, 'UTF-8') > 100) {
            $error = 'Search text must be 100 characters or fewer.';
        } else {
            list($sql, $types, $parameters, $columns) = $this->reportQuery($type, $from, $to, $search);
            $statement = $this->conn->prepare($sql);
            if ($types !== '') {
                $this->bindParameters($statement, $types, $parameters);
            }
            $statement->execute();
            $result = $statement->get_result();
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $statement->close();
        }

        if ($error === '') {
            $chartStatement = $this->conn->prepare(
                'SELECT daily.Sale_Date,
                        DATE_SUB(daily.Sale_Date, INTERVAL WEEKDAY(daily.Sale_Date) DAY) AS Week_Start,
                        DATE_FORMAT(daily.Sale_Date, "%Y-%m") AS Month,
                        daily.Total_Amount
                 FROM (
                     SELECT Sale_Date, SUM(Total_Amount) AS Total_Amount
                     FROM sale
                     WHERE Sale_Date BETWEEN ? AND ?
                     GROUP BY Sale_Date
                 ) AS daily
                 ORDER BY daily.Sale_Date'
            );
            $chartStatement->bind_param('ss', $from, $to);
            $chartStatement->execute();
            $chartResult = $chartStatement->get_result();
            $dailyTotals = array();
            $weeklyTotals = array();
            $monthlyTotals = array();
            while ($chartRow = $chartResult->fetch_assoc()) {
                $amount = (float) $chartRow['Total_Amount'];
                $dailyTotals[$chartRow['Sale_Date']] = $amount;

                $weekStart = $chartRow['Week_Start'];
                if (!isset($weeklyTotals[$weekStart])) {
                    $weeklyTotals[$weekStart] = 0.0;
                }
                $weeklyTotals[$weekStart] += $amount;

                $month = $chartRow['Month'];
                if (!isset($monthlyTotals[$month])) {
                    $monthlyTotals[$month] = 0.0;
                }
                $monthlyTotals[$month] += $amount;
            }
            $chartStatement->close();

            $salesCharts = array(
                $this->buildSalesChart('Daily sales', $dailyTotals, 14, 'days'),
                $this->buildSalesChart('Weekly sales (Monday start)', $weeklyTotals, 12, 'weeks'),
                $this->buildSalesChart('Monthly sales', $monthlyTotals, 12, 'months')
            );
        }

        $grandTotal = 0.0;
        foreach ($rows as $row) {
            if (isset($row['Total_Amount'])) {
                $grandTotal += (float) $row['Total_Amount'];
            } elseif (isset($row['Subtotal'])) {
                $grandTotal += (float) $row['Subtotal'];
            }
        }

        ob_start();
        require dirname(__DIR__) . '/views/pages/reports.php';
        $content = ob_get_clean();
        $title = 'Reports';
        $activePage = 'reports';

        require dirname(__DIR__) . '/views/layouts/application.php';
    }

    private function reportQuery($type, $from, $to, $search)
    {
        $wildcard = '%' . $search . '%';

        switch ($type) {
            case 'daily_sales':
                return array(
                    'SELECT s.Sale_Date, COUNT(*) AS Sales, SUM(s.Total_Amount) AS Total_Amount
                     FROM sale s
                     WHERE s.Sale_Date BETWEEN ? AND ?
                       AND (s.Sale_ID LIKE ? OR EXISTS (
                           SELECT 1 FROM users u WHERE u.User_ID = s.User_ID AND u.Full_Name LIKE ?
                       ))
                     GROUP BY s.Sale_Date
                     ORDER BY s.Sale_Date DESC',
                    'ssss',
                    array($from, $to, $wildcard, $wildcard),
                    array('Sale_Date' => 'Date', 'Sales' => 'Sales', 'Total_Amount' => 'Total amount')
                );

            case 'weekly_sales':
                return array(
                    'SELECT DATE_SUB(s.Sale_Date, INTERVAL WEEKDAY(s.Sale_Date) DAY) AS Week_Start,
                            COUNT(*) AS Sales, SUM(s.Total_Amount) AS Total_Amount
                     FROM sale s
                     WHERE s.Sale_Date BETWEEN ? AND ?
                       AND (s.Sale_ID LIKE ? OR EXISTS (
                           SELECT 1 FROM users u WHERE u.User_ID = s.User_ID AND u.Full_Name LIKE ?
                       ))
                     GROUP BY DATE_SUB(s.Sale_Date, INTERVAL WEEKDAY(s.Sale_Date) DAY)
                     ORDER BY Week_Start DESC',
                    'ssss',
                    array($from, $to, $wildcard, $wildcard),
                    array('Week_Start' => 'Week starting (Monday)', 'Sales' => 'Sales', 'Total_Amount' => 'Total amount')
                );

            case 'monthly_sales':
                return array(
                    'SELECT DATE_FORMAT(s.Sale_Date, "%Y-%m") AS Month,
                            COUNT(*) AS Sales, SUM(s.Total_Amount) AS Total_Amount
                     FROM sale s
                     WHERE s.Sale_Date BETWEEN ? AND ?
                       AND (s.Sale_ID LIKE ? OR EXISTS (
                           SELECT 1 FROM users u WHERE u.User_ID = s.User_ID AND u.Full_Name LIKE ?
                       ))
                     GROUP BY DATE_FORMAT(s.Sale_Date, "%Y-%m")
                     ORDER BY Month DESC',
                    'ssss',
                    array($from, $to, $wildcard, $wildcard),
                    array('Month' => 'Month', 'Sales' => 'Sales', 'Total_Amount' => 'Total amount')
                );

            case 'purchases':
                return array(
                    'SELECT p.Purchase_ID, p.Purchase_Date, s.Supplier_Name,
                            u.Full_Name AS Received_By, p.Total_Amount, p.Purchase_Status
                     FROM purchases p
                     INNER JOIN suppliers s ON s.Supplier_ID = p.Supplier_ID
                     INNER JOIN users u ON u.User_ID = p.User_ID
                     WHERE p.Purchase_Date BETWEEN ? AND ?
                       AND (p.Purchase_ID LIKE ? OR s.Supplier_Name LIKE ? OR u.Full_Name LIKE ?)
                     ORDER BY p.Purchase_Date DESC, p.Purchase_ID DESC',
                    'sssss',
                    array($from, $to, $wildcard, $wildcard, $wildcard),
                    array(
                        'Purchase_ID' => 'Purchase ID',
                        'Purchase_Date' => 'Date',
                        'Supplier_Name' => 'Supplier',
                        'Received_By' => 'Received by',
                        'Total_Amount' => 'Total amount',
                        'Purchase_Status' => 'Status'
                    )
                );

            case 'stock':
                return array(
                    'SELECT p.Product_ID, p.Product_Name, c.Category_Name, s.Supplier_Name,
                            p.Quantity, p.Reorder_Level, p.Expiry_Date
                     FROM product p
                     LEFT JOIN categories c ON c.Category_ID = p.Category_ID
                     LEFT JOIN suppliers s ON s.Supplier_ID = p.Supplier_ID
                     WHERE p.Is_Active = 1
                       AND (p.Product_Name LIKE ? OR c.Category_Name LIKE ? OR s.Supplier_Name LIKE ?)
                     ORDER BY p.Product_Name',
                    'sss',
                    array($wildcard, $wildcard, $wildcard),
                    array(
                        'Product_ID' => 'Product ID',
                        'Product_Name' => 'Product',
                        'Category_Name' => 'Category',
                        'Supplier_Name' => 'Supplier',
                        'Quantity' => 'In stock',
                        'Reorder_Level' => 'Reorder level',
                        'Expiry_Date' => 'Expiry date'
                    )
                );

            case 'low_stock':
                return array(
                    'SELECT p.Product_ID, p.Product_Name, c.Category_Name, p.Quantity,
                            p.Reorder_Level, s.Supplier_Name
                     FROM product p
                     LEFT JOIN categories c ON c.Category_ID = p.Category_ID
                     LEFT JOIN suppliers s ON s.Supplier_ID = p.Supplier_ID
                     WHERE p.Is_Active = 1
                       AND p.Quantity <= p.Reorder_Level
                       AND (p.Product_Name LIKE ? OR c.Category_Name LIKE ? OR s.Supplier_Name LIKE ?)
                     ORDER BY p.Quantity ASC, p.Product_Name',
                    'sss',
                    array($wildcard, $wildcard, $wildcard),
                    array(
                        'Product_ID' => 'Product ID',
                        'Product_Name' => 'Product',
                        'Category_Name' => 'Category',
                        'Quantity' => 'In stock',
                        'Reorder_Level' => 'Reorder level',
                        'Supplier_Name' => 'Supplier'
                    )
                );

            case 'expiry':
                return array(
                    'SELECT p.Product_ID, p.Product_Name, c.Category_Name, p.Quantity,
                            p.Expiry_Date, DATEDIFF(p.Expiry_Date, CURDATE()) AS Days_Remaining
                     FROM product p
                     LEFT JOIN categories c ON c.Category_ID = p.Category_ID
                     WHERE p.Is_Active = 1
                       AND p.Expiry_Date IS NOT NULL
                       AND p.Expiry_Date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                       AND (p.Product_Name LIKE ? OR c.Category_Name LIKE ?)
                     ORDER BY p.Expiry_Date ASC, p.Product_Name',
                    'ss',
                    array($wildcard, $wildcard),
                    array(
                        'Product_ID' => 'Product ID',
                        'Product_Name' => 'Product',
                        'Category_Name' => 'Category',
                        'Quantity' => 'In stock',
                        'Expiry_Date' => 'Expiry date',
                        'Days_Remaining' => 'Days remaining'
                    )
                );

            case 'best_selling':
                return array(
                    'SELECT p.Product_ID, p.Product_Name, SUM(sd.Quantity) AS Quantity_Sold,
                            SUM(sd.Sub_Total) AS Subtotal
                     FROM sales_details sd
                     INNER JOIN sale s ON s.Sale_ID = sd.Sale_ID
                     INNER JOIN product p ON p.Product_ID = sd.Product_ID
                     WHERE s.Sale_Date BETWEEN ? AND ? AND p.Product_Name LIKE ?
                     GROUP BY p.Product_ID, p.Product_Name
                     ORDER BY Quantity_Sold DESC, p.Product_Name
                     LIMIT 100',
                    'sss',
                    array($from, $to, $wildcard),
                    array(
                        'Product_ID' => 'Product ID',
                        'Product_Name' => 'Product',
                        'Quantity_Sold' => 'Quantity sold',
                        'Subtotal' => 'Sales total'
                    )
                );

            case 'stock_movements':
                return array(
                    'SELECT st.Transaction_ID, st.Transaction_Date, st.Transaction_Type,
                            p.Product_Name, st.Quantity, u.Full_Name, st.Description
                     FROM stock_transaction st
                     INNER JOIN product p ON p.Product_ID = st.Product_ID
                     INNER JOIN users u ON u.User_ID = st.User_ID
                     WHERE st.Transaction_Date BETWEEN ? AND ?
                       AND (st.Transaction_ID LIKE ? OR st.Transaction_Type LIKE ?
                            OR p.Product_Name LIKE ? OR st.Description LIKE ?)
                     ORDER BY st.Transaction_Date DESC, st.Transaction_ID DESC',
                    'ssssss',
                    array($from, $to, $wildcard, $wildcard, $wildcard, $wildcard),
                    array(
                        'Transaction_ID' => 'Transaction ID',
                        'Transaction_Date' => 'Date',
                        'Transaction_Type' => 'Type',
                        'Product_Name' => 'Product',
                        'Quantity' => 'Quantity / change',
                        'Full_Name' => 'Recorded by',
                        'Description' => 'Description'
                    )
                );

            case 'sales':
            default:
                return array(
                    'SELECT s.Sale_ID, s.Sale_Date, u.Full_Name, s.Total_Amount,
                            s.Sale_Status, COALESCE(SUM(p.Amount), 0) AS Paid
                     FROM sale s
                     INNER JOIN users u ON u.User_ID = s.User_ID
                     LEFT JOIN payments p ON p.Sale_ID = s.Sale_ID
                     WHERE s.Sale_Date BETWEEN ? AND ?
                       AND (s.Sale_ID LIKE ? OR u.Full_Name LIKE ?)
                     GROUP BY s.Sale_ID, s.Sale_Date, u.Full_Name, s.Total_Amount, s.Sale_Status
                     ORDER BY s.Sale_Date DESC, s.Sale_ID DESC',
                    'ssss',
                    array($from, $to, $wildcard, $wildcard),
                    array(
                        'Sale_ID' => 'Sale ID',
                        'Sale_Date' => 'Date',
                        'Full_Name' => 'Cashier',
                        'Total_Amount' => 'Total amount',
                        'Paid' => 'Paid',
                        'Sale_Status' => 'Status'
                    )
                );
        }
    }

    private function validDate($date)
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return false;
        }

        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }

    private function buildSalesChart($title, $periodTotals, $limit, $periodName)
    {
        ksort($periodTotals);
        $rows = array();
        foreach ($periodTotals as $period => $total) {
            $rows[] = array('label' => $period, 'total' => (float) $total);
        }

        $note = '';
        if (count($rows) > $limit) {
            $rows = array_slice($rows, -$limit);
            $note = 'Showing the latest ' . $limit . ' ' . $periodName . '.';
        }

        $maxTotal = 0.0;
        foreach ($rows as $row) {
            $maxTotal = max($maxTotal, $row['total']);
        }

        return array(
            'title' => $title,
            'rows' => $rows,
            'note' => $note,
            'max' => $maxTotal
        );
    }

    private function bindParameters($statement, $types, &$parameters)
    {
        $arguments = array($types);
        foreach ($parameters as &$parameter) {
            $arguments[] = &$parameter;
        }
        call_user_func_array(array($statement, 'bind_param'), $arguments);
    }
}
