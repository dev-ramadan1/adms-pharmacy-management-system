<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$sale_id) {
    die('Invalid receipt ID');
}

// Use prepared statement to avoid SQL injection and get proper error handling
$stmt = $conn->prepare("
    SELECT s.*, u.full_name as sales_person 
    FROM sales s 
    LEFT JOIN users u ON s.served_by = u.id 
    WHERE s.id = ?
");

if (!$stmt) {
    die('Database error: ' . $conn->error);
}

$stmt->bind_param('i', $sale_id);
$stmt->execute();
$result = $stmt->get_result();
$sale = $result->fetch_assoc();
$stmt->close();

// Get sale items
$stmt = $conn->prepare("
    SELECT * FROM sale_items 
    WHERE sale_id = ?
");
$stmt->bind_param('i', $sale_id);
$stmt->execute();
$result = $stmt->get_result();
$items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (!$sale) {
    die('Receipt not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - ADMS Pharmacy</title>
    <link rel="stylesheet" href="../css/print.css">
    <style>
        /* General */
        * { box-sizing: border-box; }

        /* Print styles */
        @media print {
            * { -webkit-print-color-adjust: exact; color-adjust: exact; }
            body {
                font-family: 'Courier New', monospace;
                font-size: 12px;
                line-height: 1.35;
                margin: 0;
                padding: 8px;
                color: #000;
                background: #fff;
            }

            .no-print { display: none !important; }

            .receipt {
                width: 80mm;
                margin: 0 auto;
                padding: 6px 4px;
            }

            .receipt-header { text-align: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px dashed #000; }
            .receipt-header h1 { font-size: 16px; margin: 0 0 4px; font-weight: 700; }
            .receipt-header p { margin: 0; font-size: 10px; }

            .receipt-info { margin: 8px 0; font-size: 10px; }
            .receipt-info div { margin: 3px 0; }

            .receipt-items { width: 100%; border-collapse: collapse; margin: 6px 0; font-size: 11px; }
            .receipt-items th { text-align: left; padding: 4px 2px; border-bottom: 1px dashed #000; font-weight: 700; }
            .receipt-items td { padding: 4px 2px; border-bottom: 1px dashed #ddd; }
            .receipt-items td.qty, .receipt-items td.price, .receipt-items td.total { text-align: right; white-space: nowrap; }
            .receipt-items td.item { max-width: 40mm; word-break: break-word; }
            .receipt-items th:nth-child(1), .receipt-items td.item { width: 54%; }
            .receipt-items th:nth-child(2), .receipt-items td.qty { width: 12%; }
            .receipt-items th:nth-child(3), .receipt-items td.price { width: 17%; }
            .receipt-items th:nth-child(4), .receipt-items td.total { width: 17%; }

            .receipt-total { margin-top: 8px; padding-top: 8px; border-top: 1px dashed #000; text-align: right; font-size: 12px; }
            .receipt-total div { margin-bottom: 5px; }
            .receipt-total .grand { font-size: 14px; font-weight: 800; }

            .receipt-footer { text-align: center; margin-top: 8px; font-size: 9px; }
        }

        /* Screen styles */
        @media screen {
            body { background: #f5f5f5; padding: 20px; font-family: Arial, sans-serif; }

            .receipt { background: #fff; padding: 18px; max-width: 380px; margin: 0 auto; box-shadow: 0 4px 18px rgba(0,0,0,0.06); border-radius: 6px; }
            .receipt-header h1 { font-size: 20px; color: #222; margin: 0; }
            .receipt-header p { margin: 2px 0; color: #666; font-size: 13px; }

            .print-controls { text-align: center; margin: 14px 0; }
            .print-controls button { margin: 6px 6px; padding: 8px 12px; border-radius: 6px; border: 1px solid #ccc; background: #fff; cursor: pointer; }

            .receipt-info { font-size: 13px; margin: 10px 0; color: #333; }

            .receipt-items { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 13px; }
            .receipt-items th { background: #fafafa; padding: 8px 6px; text-align: left; font-weight: 700; border-bottom: 1px solid #eee; }
            .receipt-items td { padding: 8px 6px; border-bottom: 1px solid #f2f2f2; }
            .receipt-items td.qty, .receipt-items td.price, .receipt-items td.total { text-align: right; color: #111; }
            .receipt-items td.item { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

            .receipt-total { margin-top: 12px; padding-top: 10px; border-top: 1px solid #eee; text-align: right; }
            .receipt-total div { margin-bottom: 6px; font-size: 14px; }
            .receipt-total .grand { font-size: 18px; font-weight: 800; color: #000; display: inline-block; padding: 4px 8px; border-radius: 4px; }

            .receipt-footer { text-align: center; margin-top: 12px; font-size: 12px; color: #666; }
        }
    </style>
</head>
<body>
    <div class="print-controls no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Receipt
        </button>
        <button onclick="window.close()" class="btn btn-outline">
            <i class="fas fa-times"></i> Close
        </button>
        <div id="mobile-instruction" style="display:none; margin-top:8px; font-size:12px; color:#333;">
            Tap "Print Receipt" to open print preview on your phone.
        </div>
    </div>
    
    <div class="receipt">
        <div class="receipt-header">
            <h1>ADMS PHARMACY</h1>
            <p>Sales Management System</p>
            <p>123 Health Street, Medical City</p>
            <p>Phone: (233) 123-456-7890</p>
            <p>Email: info@admspharmacy.com</p>
        </div>
        
        <div class="receipt-info">
            <div><strong>Receipt No:</strong> <?php echo $sale['receipt_no']; ?></div>
            <div><strong>Date:</strong> <?php echo formatDateGH($sale['sale_date']); ?></div>
            <div><strong>Time:</strong> <?php echo formatTimeGH($sale['sale_date']); ?></div>
            <div><strong>Customer:</strong> <?php echo htmlspecialchars($sale['customer_name']); ?></div>
            <div><strong>Served by:</strong> <?php echo $sale['sales_person']; ?></div>
        </div>
        
        <table class="receipt-items">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td class="item"><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                    <td class="qty"><?php echo $item['quantity']; ?></td>
                    <td class="price">₵<?php echo number_format($item['unit_price'], 2); ?></td>
                    <td class="total">₵<?php echo number_format($item['total_price'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="receipt-total">
            <div>
                <strong>Subtotal:</strong> 
                ₵<?php echo number_format($sale['total_amount'], 2); ?>
            </div>
            <div>
                <strong>Payment Method:</strong> 
                <?php echo strtoupper($sale['payment_method']); ?>
            </div>
            <div style="font-size: 16px; font-weight: bold;">
                <strong>TOTAL:</strong> 
                ₵<?php echo number_format($sale['total_amount'], 2); ?>
            </div>
        </div>
        
        <div class="receipt-footer">
            <p>Thank you for your purchase!</p>
            <p>** This is a computer generated receipt **</p>
            <p>** No signature required **</p>
        </div>
    </div>
    
    <script>
        // Avoid auto-print on mobile devices; show instruction instead.
        function isMobileDevice() {
            return /Mobi|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || (window.innerWidth && window.innerWidth < 768);
        }

        window.addEventListener('load', function() {
            var mobileInstruction = document.getElementById('mobile-instruction');
            if (isMobileDevice()) {
                if (mobileInstruction) mobileInstruction.style.display = 'block';
                // Do not call window.print() automatically on mobile — many mobile browsers block it.
            } else {
                // Auto-print on non-mobile devices (opened in a new window/tab)
                setTimeout(function() {
                    window.print();
                }, 500);
            }

            // Close window after printing only when appropriate (non-mobile and opened by a script)
            window.onafterprint = function() {
                if (!isMobileDevice() && window.opener) {
                    setTimeout(function() {
                        window.close();
                    }, 500);
                }
            };
        });
    </script>
</body>
</html>