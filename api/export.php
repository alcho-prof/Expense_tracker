<?php
/**
 * Export API - Personal Finance Tracker
 */

require_once '../includes/session.php';
require_once '../models/Transaction.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$userId = getCurrentUserId();
$transactionModel = new Transaction();

$format = $_GET['format'] ?? 'csv';
$startDate = $_GET['start'] ?? date('Y-01-01');
$endDate = $_GET['end'] ?? date('Y-m-d');

$filters = [
    'start_date' => $startDate,
    'end_date' => $endDate
];

$transactions = $transactionModel->getAll($userId, $filters, 10000, 0);

switch ($format) {
    case 'csv':
        exportCSV($transactions, $startDate, $endDate);
        break;
    case 'pdf':
        exportPDF($transactions, $startDate, $endDate);
        break;
    case 'excel':
        exportExcel($transactions, $startDate, $endDate);
        break;
    default:
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid format']);
}

function exportCSV($transactions, $startDate, $endDate)
{
    $filename = "transactions_{$startDate}_to_{$endDate}.csv";

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Header row
    fputcsv($output, ['Date', 'Type', 'Category', 'Description', 'Amount', 'Payment Method', 'Notes']);

    // Data rows
    foreach ($transactions as $t) {
        fputcsv($output, [
            $t['transaction_date'],
            ucfirst($t['type']),
            $t['category_name'],
            $t['description'],
            $t['amount'],
            ucfirst(str_replace('_', ' ', $t['payment_method'])),
            $t['notes'] ?? ''
        ]);
    }

    // Summary
    fputcsv($output, []);
    fputcsv($output, ['Summary']);

    $totalIncome = array_sum(array_map(fn($t) => $t['type'] === 'income' ? $t['amount'] : 0, $transactions));
    $totalExpense = array_sum(array_map(fn($t) => $t['type'] === 'expense' ? $t['amount'] : 0, $transactions));

    fputcsv($output, ['Total Income', '', '', '', $totalIncome]);
    fputcsv($output, ['Total Expenses', '', '', '', $totalExpense]);
    fputcsv($output, ['Net Balance', '', '', '', $totalIncome - $totalExpense]);

    fclose($output);
    exit();
}

function exportPDF($transactions, $startDate, $endDate)
{
    // For PDF export, you would typically use a library like TCPDF or DOMPDF
    // Here's a simple HTML-to-PDF approach

    $html = '<!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            h1 { color: #333; font-size: 18px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f5f5f5; }
            .income { color: green; }
            .expense { color: red; }
            .summary { margin-top: 20px; padding: 15px; background: #f9f9f9; }
        </style>
    </head>
    <body>
        <h1>Financial Report</h1>
        <p>Period: ' . $startDate . ' to ' . $endDate . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>';

    foreach ($transactions as $t) {
        $class = $t['type'] === 'income' ? 'income' : 'expense';
        $html .= '<tr>
            <td>' . $t['transaction_date'] . '</td>
            <td class="' . $class . '">' . ucfirst($t['type']) . '</td>
            <td>' . htmlspecialchars($t['category_name']) . '</td>
            <td>' . htmlspecialchars($t['description']) . '</td>
            <td class="' . $class . '">₹' . number_format($t['amount'], 2) . '</td>
        </tr>';
    }

    $totalIncome = array_sum(array_map(fn($t) => $t['type'] === 'income' ? $t['amount'] : 0, $transactions));
    $totalExpense = array_sum(array_map(fn($t) => $t['type'] === 'expense' ? $t['amount'] : 0, $transactions));

    $html .= '</tbody>
        </table>
        
        <div class="summary">
            <p><strong>Total Income:</strong> <span class="income">₹' . number_format($totalIncome, 2) . '</span></p>
            <p><strong>Total Expenses:</strong> <span class="expense">₹' . number_format($totalExpense, 2) . '</span></p>
            <p><strong>Net Balance:</strong> ₹' . number_format($totalIncome - $totalExpense, 2) . '</p>
        </div>
        
        <p style="margin-top: 30px; color: #666; font-size: 10px;">Generated on ' . date('Y-m-d H:i:s') . '</p>
    </body>
    </html>';

    // Simple HTML download (for proper PDF, use TCPDF or DOMPDF)
    $filename = "report_{$startDate}_to_{$endDate}.html";
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $html;
    exit();
}

function exportExcel($transactions, $startDate, $endDate)
{
    // For proper Excel export, use PhpSpreadsheet
    // Here we'll use CSV with Excel-compatible format

    $filename = "transactions_{$startDate}_to_{$endDate}.xls";

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "<table border='1'>";
    echo "<tr><th>Date</th><th>Type</th><th>Category</th><th>Description</th><th>Amount</th><th>Payment Method</th></tr>";

    foreach ($transactions as $t) {
        echo "<tr>";
        echo "<td>" . $t['transaction_date'] . "</td>";
        echo "<td>" . ucfirst($t['type']) . "</td>";
        echo "<td>" . htmlspecialchars($t['category_name']) . "</td>";
        echo "<td>" . htmlspecialchars($t['description']) . "</td>";
        echo "<td>" . $t['amount'] . "</td>";
        echo "<td>" . ucfirst(str_replace('_', ' ', $t['payment_method'])) . "</td>";
        echo "</tr>";
    }

    echo "</table>";

    $totalIncome = array_sum(array_map(fn($t) => $t['type'] === 'income' ? $t['amount'] : 0, $transactions));
    $totalExpense = array_sum(array_map(fn($t) => $t['type'] === 'expense' ? $t['amount'] : 0, $transactions));

    echo "<br><table border='1'>";
    echo "<tr><td><strong>Total Income</strong></td><td>" . $totalIncome . "</td></tr>";
    echo "<tr><td><strong>Total Expenses</strong></td><td>" . $totalExpense . "</td></tr>";
    echo "<tr><td><strong>Net Balance</strong></td><td>" . ($totalIncome - $totalExpense) . "</td></tr>";
    echo "</table>";

    exit();
}
?>