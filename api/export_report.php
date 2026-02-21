<?php
require_once '../config/database.php';
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.csv"');

if (!isLoggedIn()) {
    exit();
}

$type = $_GET['type'] ?? 'daily';
$start_date = $_GET['start'] ?? date('Y-m-01');
$end_date = $_GET['end'] ?? date('Y-m-t');

$output = fopen('php://output', 'w');

switch ($type) {
    case 'daily':
        // Daily sales report
        $result = $conn->query("
            SELECT DATE(sale_date) as Date,
                   COUNT(*) as Sales_Count,
                   SUM(total_amount) as Total_Revenue,
                   AVG(total_amount) as Average_Sale
            FROM sales 
            WHERE sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY DATE(sale_date)
            ORDER BY Date DESC
        ");
        
        fputcsv($output, ['Date', 'Sales Count', 'Total Revenue (₵)', 'Average Sale (₵)']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['Date'],
                $row['Sales_Count'],
                number_format($row['Total_Revenue'], 2),
                number_format($row['Average_Sale'], 2)
            ]);
        }
        break;
        
    case 'monthly':
        // Monthly sales report
        $result = $conn->query("
            SELECT DATE_FORMAT(sale_date, '%Y-%m') as Month,
                   COUNT(*) as Sales_Count,
                   SUM(total_amount) as Total_Revenue,
                   AVG(total_amount) as Average_Sale,
                   MIN(total_amount) as Min_Sale,
                   MAX(total_amount) as Max_Sale
            FROM sales 
            WHERE YEAR(sale_date) = YEAR(CURDATE())
            GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
            ORDER BY Month DESC
        ");
        
        fputcsv($output, ['Month', 'Sales Count', 'Total Revenue (₵)', 'Average Sale (₵)', 'Min Sale (₵)', 'Max Sale (₵)']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['Month'],
                $row['Sales_Count'],
                number_format($row['Total_Revenue'], 2),
                number_format($row['Average_Sale'], 2),
                number_format($row['Min_Sale'], 2),
                number_format($row['Max_Sale'], 2)
            ]);
        }
        break;
        
    case 'products':
        // Product sales report
        $result = $conn->query("
            SELECT m.name as Product,
                   SUM(si.quantity) as Quantity_Sold,
                   COUNT(DISTINCT si.sale_id) as Times_Sold,
                   SUM(si.total_price) as Total_Revenue,
                   AVG(si.unit_price) as Average_Price
            FROM sale_items si
            JOIN medicines m ON si.medicine_id = m.id
            JOIN sales s ON si.sale_id = s.id
            WHERE s.sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY m.id
            ORDER BY Quantity_Sold DESC
        ");
        
        fputcsv($output, ['Product', 'Quantity Sold', 'Times Sold', 'Total Revenue (₵)', 'Average Price (₵)']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['Product'],
                $row['Quantity_Sold'],
                $row['Times_Sold'],
                number_format($row['Total_Revenue'], 2),
                number_format($row['Average_Price'], 2)
            ]);
        }
        break;
        
    case 'staff':
        // Staff performance report
        $result = $conn->query("
            SELECT u.full_name as Staff,
                   COUNT(s.id) as Sales_Count,
                   SUM(s.total_amount) as Total_Revenue,
                   AVG(s.total_amount) as Average_Sale,
                   MIN(s.total_amount) as Min_Sale,
                   MAX(s.total_amount) as Max_Sale
            FROM sales s
            JOIN users u ON s.served_by = u.id
            WHERE s.sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY u.id
            ORDER BY Total_Revenue DESC
        ");
        
        fputcsv($output, ['Staff Member', 'Sales Count', 'Total Revenue (₵)', 'Average Sale (₵)', 'Min Sale (₵)', 'Max Sale (₵)']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['Staff'],
                $row['Sales_Count'],
                number_format($row['Total_Revenue'], 2),
                number_format($row['Average_Sale'], 2),
                number_format($row['Min_Sale'], 2),
                number_format($row['Max_Sale'], 2)
            ]);
        }
        break;
        
    case 'payment_methods':
        // Payment methods report
        $result = $conn->query("
            SELECT payment_method as Method,
                   COUNT(*) as Transactions,
                   SUM(total_amount) as Total_Amount,
                   AVG(total_amount) as Average_Amount
            FROM sales 
            WHERE sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY payment_method
            ORDER BY Total_Amount DESC
        ");
        
        fputcsv($output, ['Payment Method', 'Transactions', 'Total Amount (₵)', 'Average Amount (₵)']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                strtoupper($row['Method']),
                $row['Transactions'],
                number_format($row['Total_Amount'], 2),
                number_format($row['Average_Amount'], 2)
            ]);
        }
        break;
}

fclose($output);
?>