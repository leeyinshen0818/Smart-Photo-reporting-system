<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use TCPDF;
use Exception;
class UserController extends Controller
{
    private $user;

    public function __construct()
    {
        $this->user = new User();
    }

    public function index()
    {
        $categories = $this->user->getCategories();
        $products = $this->user->getProducts();
        $quickProducts = $this->user->getQuickProducts();
        $this->view('users/index', compact('categories', 'products', 'quickProducts'));
    }

    public function generateReceipt()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $products = $_POST['products'] ?? [];
            $paymentMethod = $_POST['payment_method'] ?? 'cash';
            $skipReceipt = isset($_POST['skip_receipt']) && $_POST['skip_receipt'] === '1';
            $receiptProducts = [];
            $totalPrice = 0;

            // Calculate total price first
            foreach ($products as $product) {
                $totalPrice += floatval($product['price']);
            }

            // Create order with payment method
            $orderId = $this->user->createOrder($totalPrice, $paymentMethod);

            if ($orderId) {
                foreach ($products as $product) {
                    $category = $product['category'] ?? '';
                    $quantity = $product['quantity'] ?? 0;
                    $price = $product['price'] ?? 0;
                    $remarks = $product['remarks'] ?? '';

                    $productDetails = [
                        'type' => $product['type'] ?? '',
                        'sub_type' => $product['subtype'] ?? null
                    ];

                    if ($category && $quantity > 0) {
                        $productId = $this->user->getOrCreateProduct($category, $productDetails);

                        if ($productId) {
                            $this->user->saveReceipt($orderId, $productId, $quantity, $price, $remarks);

                            $receiptProducts[] = [
                                'category' => $category,
                                'type' => $productDetails['type'],
                                'sub_type' => $productDetails['sub_type'],
                                'quantity' => $quantity,
                                'price' => $price,
                                'remarks' => $remarks
                            ];
                        }
                    }
                }

                if (!empty($receiptProducts) && !$skipReceipt) {
                    $this->view('users/receipt', [
                        'order_id' => $orderId,
                        'products' => $receiptProducts,
                        'total_price' => $totalPrice,
                        'payment_method' => $paymentMethod
                    ]);
                    exit;
                }
            }
        }

        header('Location: /');
        exit;
    }

    public function sales()
    {
        // Get selected date or default to today
        $selectedDate = $_GET['date'] ?? date('Y-m-d');

        // Get daily sales with payment method breakdown
        $dailySales = $this->user->getDailySales($selectedDate);

        // Get monthly totals with payment method breakdown
        $monthlyData = $this->user->getMonthlyTotals(date('Y-m-d'));
        $monthlyTotal = $monthlyData['total'] ?? 0;
        $monthlyCashTotal = $monthlyData['cash'] ?? 0;
        $monthlyQrTotal = $monthlyData['qr'] ?? 0;

        // Get orders for selected date
        $orders = $this->user->getOrders($selectedDate);

        $this->view('users/sales', compact(
            'dailySales',
            'monthlyTotal',
            'monthlyCashTotal',
            'monthlyQrTotal',
            'orders',
            'selectedDate'
        ));
    }

    public function viewOrder($orderId)
    {
        $orderDetails = $this->user->getOrderDetails($orderId);
        $this->view('users/order_details', compact('orderDetails'));
    }

    public function products()
    {
        $categories = $this->user->getCategories();
        $products = $this->user->getProducts();
        $activeTab = $_GET['tab'] ?? 'categories'; // Get the active tab from URL
        $this->view('users/products', compact('categories', 'products', 'activeTab'));
    }

    public function addProduct()
    {
        $categoryId = $_POST['category_id'] ?? '';
        $type = $_POST['type'] ?? '';
        $subType = $_POST['sub_type'] ?? '';
        $price = $_POST['price'] ?? 0;

        // If subtype is empty string, set it to null
        $subType = $subType === '' ? null : $subType;

        if ($this->user->addProduct($categoryId, $type, $subType, $price)) {
            header('Location: /products?tab=products');
        } else {
            // Handle error
            echo "Failed to add product";
        }
    }

    public function addCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $categoryName = $_POST['category_name'] ?? '';

            if ($this->user->addCategory($categoryName)) {
                header('Location: /products');
                exit;
            }
        }
        header('Location: /products');
        exit;
    }

    public function removeProduct($id)
    {
        if ($this->user->removeProduct($id)) {
            header('Location: /products?tab=products');
            exit;
        }
        header('Location: /products?tab=products');
        exit;
    }

    public function removeCategory($id)
    {
        if ($this->user->removeCategory($id)) {
            header('Location: /products');
            exit;
        }
        header('Location: /products');
        exit;
    }

    public function reports()
    {
        $reportType = $_GET['report_type'] ?? 'daily';

        // Handle date selection based on report type
        if ($reportType == 'monthly') {
            // Use year and month from GET, or default to current year/month
            $year = $_GET['year'] ?? date('Y');
            $month = $_GET['month'] ?? date('m');
            $selectedDate = $year . '-' . $month . '-01'; // Always use first day of month
        } else if ($reportType == 'annual') {
            $year = $_GET['date'] ?? date('Y');
            $selectedDate = $year . '-01-01'; // Always use first day of year
        } else {
            // Daily report
            $selectedDate = $_GET['date'] ?? date('Y-m-d');
        }

        // Get daily breakdown for both daily and monthly reports
        if ($reportType == 'daily' || $reportType == 'monthly') {
            $dailyBreakdown = $this->user->getDailyBreakdown($selectedDate);
        } else {
            $dailyBreakdown = [];
        }

        // Get monthly totals for annual report
        $monthlyTotals = [];
        if ($reportType == 'annual') {
            $year = date('Y', strtotime($selectedDate));
            for ($month = 1; $month <= 12; $month++) {
                $monthDate = sprintf('%s-%02d-01', $year, $month);
                $monthlyData = $this->user->getMonthlyTotals($monthDate);
                $monthlyTotals[] = [
                    'month' => date('F', strtotime($monthDate)),
                    'total' => $monthlyData['total'] ?? 0
                ];
            }
        }

        $categorySales = $this->user->getCategorySales($reportType, $selectedDate);
        $productSales = $this->user->getProductSales($reportType, $selectedDate);
        $totalSales = array_sum(array_column($categorySales, 'total_sales'));

        $salesByMethod = $this->user->getSalesByPaymentMethod($reportType, $selectedDate);
        $cashSales = $salesByMethod['cash'];
        $qrSales = $salesByMethod['qr'];

        $this->view('users/reports', [
            'reportType' => $reportType,
            'selectedDate' => $selectedDate,
            'categorySales' => $categorySales,
            'productSales' => $productSales,
            'totalSales' => $totalSales,
            'cashSales' => $cashSales,
            'qrSales' => $qrSales,
            'dailyBreakdown' => $dailyBreakdown,
            'monthlyTotals' => $monthlyTotals
        ]);
    }

    public function updateCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'] ?? '';
            $name = trim($_POST['name'] ?? '');

            if (empty($id) || empty($name)) {
                echo json_encode(['success' => false]);
                return;
            }

            $model = new User();
            $success = $model->updateCategory($id, $name);

            echo json_encode(['success' => $success]);
            return;
        }
    }

    public function updateProduct()
    {
        try {
            $id = $_POST['id'] ?? null;
            $type = $_POST['type'] ?? '';
            $subType = $_POST['sub_type'] ?? '';

            if (!$id || !$type) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                return;
            }

            $success = $this->user->updateProduct($id, $type, $subType);

            if ($success) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update product']);
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An error occurred']);
        }
    }

    public function getTypes()
    {
        $category = $_GET['category'] ?? '';
        if (empty($category)) {
            echo json_encode([]);
            return;
        }

        $model = new User();
        $types = $model->getTypesByCategory($category);
        echo json_encode($types);
    }

    public function getSubtypes()
    {
        $category = $_GET['category'] ?? '';
        $type = $_GET['type'] ?? '';
        if (empty($category) || empty($type)) {
            echo json_encode([]);
            return;
        }

        $model = new User();
        $subtypes = $model->getSubtypesByCategoryAndType($category, $type);
        echo json_encode($subtypes);
    }

    public function downloadReport()
    {
        require_once('../vendor/autoload.php');

        $reportType = $_POST['report_type'] ?? 'daily';
        $selectedDate = $_POST['date'] ?? date('Y-m-d');

        $model = new User();

        // Get sales data
        $salesSummary = $model->getSalesSummary($reportType, $selectedDate);
        $totalSales = $salesSummary['total_sales'] ?? 0;

        // Get payment method breakdown
        $salesByMethod = $this->user->getSalesByPaymentMethod($reportType, $selectedDate);
        $cashSales = $salesByMethod['cash'];
        $qrSales = $salesByMethod['qr'];

        // Get category and product sales with order counts
        $categorySales = $model->getCategorySales($reportType, $selectedDate);  // This now includes order_count
        $productSales = $model->getProductSales($reportType, $selectedDate);    // This now includes type_count

        // Get daily breakdown
        $dailyBreakdown = [];
        if ($reportType == 'daily' || $reportType == 'monthly') {
            $dailyBreakdown = $model->getDailyBreakdown($selectedDate);
        }

        // Create PDF
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        // Get page width for calculations
        $pageWidth = $pdf->getPageWidth() - 30; // 30 is total left and right margin

        // Simple Header
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Smart Photo and Watches - Sales Report', 0, 1, 'C');

        // Report Type and Date
        $pdf->SetFont('helvetica', '', 12);
        switch ($reportType) {
            case 'monthly':
                $reportDate = date('F Y', strtotime($selectedDate));
                $filename = 'MonthlyReport_' . date('Y-m', strtotime($selectedDate)) . '.pdf';
                break;
            case 'annual':
                $reportDate = date('Y', strtotime($selectedDate));
                $filename = 'AnnualReport_' . date('Y', strtotime($selectedDate)) . '.pdf';
                break;
            default: // daily
                $reportDate = date('d F Y', strtotime($selectedDate));
                $filename = 'DailyReport_' . date('Y-m-d', strtotime($selectedDate)) . '.pdf';
        }
        $pdf->Cell(0, 8, ucfirst($reportType) . ' Report - ' . $reportDate, 0, 1, 'C');

        // Total Sales Summary - Header Style
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'Total Sales: RM ' . number_format($totalSales, 2), 0, 1, 'C');

        // Payment Method Breakdown
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 8, 'Cash: RM ' . number_format($cashSales, 2) .
            ' (' . number_format(($totalSales > 0 ? ($cashSales / $totalSales) * 100 : 0), 1) . '%)', 0, 1, 'C');
        $pdf->Cell(0, 8, 'QR: RM ' . number_format($qrSales, 2) .
            ' (' . number_format(($totalSales > 0 ? ($qrSales / $totalSales) * 100 : 0), 1) . '%)', 0, 1, 'C');

        // Add some space before the next section
        $pdf->Ln(5);

        // Monthly Sales Breakdown for Annual Report
        if ($reportType == 'annual') {
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell($pageWidth, 8, 'Monthly Sales Breakdown', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 10);

            // Table Header
            $pdf->SetFillColor(248, 249, 250);
            $monthWidth = $pageWidth * 0.25;    // 25%
            $cashWidth = $pageWidth * 0.25;     // 25%
            $qrWidth = $pageWidth * 0.25;       // 25%
            $totalWidth = $pageWidth * 0.25;    // 25%

            $pdf->Cell($monthWidth, 8, 'Month', 1, 0, 'L', true);
            $pdf->Cell($cashWidth, 8, 'Cash (RM)', 1, 0, 'R', true);
            $pdf->Cell($qrWidth, 8, 'QR (RM)', 1, 0, 'R', true);
            $pdf->Cell($totalWidth, 8, 'Total (RM)', 1, 1, 'R', true);

            // Get monthly totals
            $year = date('Y', strtotime($selectedDate));
            $annualTotal = 0;
            $annualCash = 0;
            $annualQR = 0;

            for ($month = 1; $month <= 12; $month++) {
                $monthDate = sprintf('%s-%02d-01', $year, $month);
                $monthlyData = $model->getMonthlyTotals($monthDate);
                $monthTotal = $monthlyData['total'] ?? 0;
                $monthCash = $monthlyData['cash'] ?? 0;
                $monthQR = $monthlyData['qr'] ?? 0;

                $annualTotal += $monthTotal;
                $annualCash += $monthCash;
                $annualQR += $monthQR;

                $pdf->Cell($monthWidth, 7, date('F Y', strtotime($monthDate)), 1, 0, 'L');
                $pdf->Cell($cashWidth, 7, number_format($monthCash, 2), 1, 0, 'R');
                $pdf->Cell($qrWidth, 7, number_format($monthQR, 2), 1, 0, 'R');
                $pdf->Cell($totalWidth, 7, number_format($monthTotal, 2), 1, 1, 'R');
            }

            // Annual Total
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->Cell($monthWidth, 7, 'Annual Total', 1, 0, 'L', true);
            $pdf->Cell($cashWidth, 7, number_format($annualCash, 2), 1, 0, 'R', true);
            $pdf->Cell($qrWidth, 7, number_format($annualQR, 2), 1, 0, 'R', true);
            $pdf->Cell($totalWidth, 7, number_format($annualTotal, 2), 1, 1, 'R', true);
        }

        // Daily Sales Breakdown
        if ($reportType == 'daily') {
            // Remove AddPage() and show after header
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell($pageWidth, 8, 'Daily Sales Breakdown', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 10);

            // Table Headers
            $pdf->SetFillColor(248, 249, 250);
            $timeWidth = $pageWidth * 0.15;     // 15%
            $receiptWidth = $pageWidth * 0.60;  // 60%
            $amountWidth = $pageWidth * 0.25;   // 25%

            $pdf->Cell($timeWidth, 7, 'Time', 1, 0, 'L', true);
            $pdf->Cell($receiptWidth, 7, 'Receipt ID', 1, 0, 'L', true);
            $pdf->Cell($amountWidth, 7, 'Amount (RM)', 1, 1, 'R', true);

            if (!empty($dailyBreakdown)) {
                $totalAmount = 0;
                foreach ($dailyBreakdown as $sale) {
                    $totalAmount += $sale['total_amount'];

                    $pdf->Cell($timeWidth, 7, date('h:i A', strtotime($sale['created_at'])), 1, 0, 'L');

                    // Receipt ID with product types
                    $receiptText = $sale['receipt_id'];
                    if (!empty($sale['product_types'])) {
                        $receiptText .= ' (' . $sale['product_types'] . ')';
                    }
                    $pdf->Cell($receiptWidth, 7, $receiptText, 1, 0, 'L');

                    $pdf->Cell($amountWidth, 7, number_format($sale['total_amount'], 2), 1, 1, 'R');
                }

                // Daily Total
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->Cell($timeWidth + $receiptWidth, 7, 'Daily Total', 1, 0, 'R', true);
                $pdf->Cell($amountWidth, 7, number_format($totalAmount, 2), 1, 1, 'R', true);
            } else {
                $pdf->Cell($pageWidth, 7, 'No sales data available for this day', 1, 1, 'C');
            }
        }

        // For monthly report
        if ($reportType == 'monthly') {
            // Remove AddPage() and show after header
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell($pageWidth, 8, 'Daily Sales Breakdown', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 10);

            // Table Headers
            $pdf->SetFillColor(248, 249, 250);
            $dateWidth = $pageWidth * 0.15;     // 15%
            $receiptWidth = $pageWidth * 0.60;  // 60%
            $amountWidth = $pageWidth * 0.25;   // 25%

            $pdf->Cell($dateWidth, 7, 'Date', 1, 0, 'L', true);
            $pdf->Cell($receiptWidth, 7, 'Receipt ID', 1, 0, 'L', true);
            $pdf->Cell($amountWidth, 7, 'Amount (RM)', 1, 1, 'R', true);

            if (!empty($dailyBreakdown)) {
                $totalAmount = 0;
                $currentDate = '';
                $dailyTotal = 0;

                foreach ($dailyBreakdown as $index => $sale) {
                    $saleDate = $sale['sale_date'];
                    $totalAmount += $sale['total_amount'];

                    // If date changed or first item
                    if ($currentDate !== $saleDate) {
                        // Show previous day's total if not first item
                        if ($currentDate !== '' && $dailyTotal > 0) {
                            $pdf->SetFont('helvetica', 'B', 10);
                            $pdf->Cell($dateWidth + $receiptWidth, 7, 'Total for ' . date('d/m/Y', strtotime($currentDate)), 1, 0, 'R', true);
                            $pdf->Cell($amountWidth, 7, number_format($dailyTotal, 2), 1, 1, 'R', true);
                            $pdf->SetFont('helvetica', '', 10);
                        }

                        $currentDate = $saleDate;
                        $dailyTotal = 0;
                    }

                    $dailyTotal += $sale['total_amount'];

                    $pdf->Cell($dateWidth, 7, date('d/m/Y', strtotime($sale['sale_date'])), 1, 0, 'L');

                    // Receipt ID with product types
                    $receiptText = $sale['receipt_id'];
                    if (!empty($sale['product_types'])) {
                        $receiptText .= ' (' . $sale['product_types'] . ')';
                    }
                    $pdf->Cell($receiptWidth, 7, $receiptText, 1, 0, 'L');

                    $pdf->Cell($amountWidth, 7, number_format($sale['total_amount'], 2), 1, 1, 'R');

                    // Show last day's total
                    if ($index === count($dailyBreakdown) - 1 && $dailyTotal > 0) {
                        $pdf->SetFont('helvetica', 'B', 10);
                        $pdf->Cell($dateWidth + $receiptWidth, 7, 'Total for ' . date('d/m/Y', strtotime($saleDate)), 1, 0, 'R', true);
                        $pdf->Cell($amountWidth, 7, number_format($dailyTotal, 2), 1, 1, 'R', true);
                    }
                }

                // Monthly Total
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->Cell($dateWidth + $receiptWidth, 7, 'Monthly Total', 1, 0, 'R', true);
                $pdf->Cell($amountWidth, 7, number_format($totalAmount, 2), 1, 1, 'R', true);
            } else {
                $pdf->Cell($pageWidth, 7, 'No sales data available for this month', 1, 1, 'C');
            }
        }

        // Category Sales
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell($pageWidth, 8, 'Category Sales', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);

        // Category Table Headers
        $pdf->SetFillColor(248, 249, 250);
        $categoryWidth = $pageWidth * 0.45;   // 45%
        $orderWidth = $pageWidth * 0.15;      // 15%
        $qtyWidth = $pageWidth * 0.15;        // 15%
        $salesWidth = $pageWidth * 0.25;      // 25%

        $pdf->Cell($categoryWidth, 7, 'Category', 1, 0, 'L', true);
        $pdf->Cell($orderWidth, 7, 'No. Order', 1, 0, 'C', true);
        $pdf->Cell($qtyWidth, 7, 'Quantity', 1, 0, 'C', true);
        $pdf->Cell($salesWidth, 7, 'Sales (RM)', 1, 1, 'R', true);

        foreach ($categorySales as $category) {
            $pdf->Cell($categoryWidth, 7, $category['category'], 1, 0, 'L');
            $pdf->Cell($orderWidth, 7, $category['order_count'] ?? 0, 1, 0, 'C');
            $pdf->Cell($qtyWidth, 7, $category['total_quantity'], 1, 0, 'C');
            $pdf->Cell($salesWidth, 7, number_format($category['total_sales'], 2), 1, 1, 'R');
        }

        // Category Total
        $pdf->SetFont('helvetica', 'B', 10);
        $totalOrders = array_sum(array_column($categorySales, 'order_count'));
        $totalQty = array_sum(array_column($categorySales, 'total_quantity'));
        $totalSalesAmt = array_sum(array_column($categorySales, 'total_sales'));

        $pdf->Cell($categoryWidth, 7, 'Total', 1, 0, 'R', true);
        $pdf->Cell($orderWidth, 7, $totalOrders, 1, 0, 'C', true);
        $pdf->Cell($qtyWidth, 7, $totalQty, 1, 0, 'C', true);
        $pdf->Cell($salesWidth, 7, number_format($totalSalesAmt, 2), 1, 1, 'R', true);
        $pdf->SetFont('helvetica', '', 10);

        // Product Sales
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell($pageWidth, 8, 'Product Sales', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);

        // Product Table Headers
        $pdf->SetFillColor(248, 249, 250);
        $catWidth = $pageWidth * 0.30;     // 30%
        $typeWidth = $pageWidth * 0.30;    // 30%
        $orderWidth = $pageWidth * 0.10;   // 10%
        $qtyWidth = $pageWidth * 0.15;     // 15%
        $amtWidth = $pageWidth * 0.15;     // 15%

        $pdf->Cell($catWidth, 7, 'Category', 1, 0, 'L', true);
        $pdf->Cell($typeWidth, 7, 'Type', 1, 0, 'L', true);
        $pdf->Cell($orderWidth, 7, 'No. Order', 1, 0, 'C', true);
        $pdf->Cell($qtyWidth, 7, 'Qty', 1, 0, 'C', true);
        $pdf->Cell($amtWidth, 7, 'Sales (RM)', 1, 1, 'R', true);

        foreach ($productSales as $product) {
            $pdf->Cell($catWidth, 7, $product['category'], 1, 0, 'L');
            $pdf->Cell($typeWidth, 7, $product['type'], 1, 0, 'L');
            $pdf->Cell($orderWidth, 7, $product['type_count'] ?? 0, 1, 0, 'C');
            $pdf->Cell($qtyWidth, 7, $product['quantity'], 1, 0, 'C');
            $pdf->Cell($amtWidth, 7, number_format($product['total_sales'], 2), 1, 1, 'R');
        }

        // Product Total
        $pdf->SetFont('helvetica', 'B', 10);
        $prodTotalOrders = array_sum(array_column($productSales, 'type_count'));
        $prodTotalQty = array_sum(array_column($productSales, 'quantity'));
        $prodTotalSales = array_sum(array_column($productSales, 'total_sales'));

        $pdf->Cell($catWidth + $typeWidth, 7, 'Total', 1, 0, 'R', true);
        $pdf->Cell($orderWidth, 7, $prodTotalOrders, 1, 0, 'C', true);
        $pdf->Cell($qtyWidth, 7, $prodTotalQty, 1, 0, 'C', true);
        $pdf->Cell($amtWidth, 7, number_format($prodTotalSales, 2), 1, 1, 'R', true);
        $pdf->SetFont('helvetica', '', 10);

        // Generated Date
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->Cell($pageWidth, 5, 'Generated on: ' . date('d/m/Y h:i A'), 0, 0, 'R');

        // Output PDF
        $pdf->Output($filename, 'D');
        exit;
    }

    public function addQuickProduct()
    {
        header('Content-Type: application/json');
        try {
            $category = $_POST['category'] ?? '';
            $type = $_POST['type'] ?? '';
            $subtype = $_POST['subtype'] ?? '';
            $quantity = intval($_POST['quantity'] ?? 1);
            $price = floatval($_POST['price'] ?? 0);
            $label = $_POST['label'] ?? '';

            if (empty($category) || empty($type) || empty($label)) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                exit;
            }

            $success = $this->user->addQuickProduct($category, $type, $subtype, $quantity, $price, $label);
            echo json_encode(['success' => $success]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function removeQuickProduct($id)
    {
        header('Content-Type: application/json');
        try {
            $success = $this->user->removeQuickProduct($id);
            echo json_encode(['success' => $success]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function removeOrder($id)
    {
        try {
            if ($this->user->removeOrder($id)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to remove order']);
            }
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}
