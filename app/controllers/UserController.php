<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use TCPDF;
use Exception;
class UserController extends Controller
{
    private const MAX_REMARKS_LENGTH = 500;

    /** Session key holding single-use sale tokens that already created an order. */
    private const USED_SALE_TOKENS = 'used_sale_tokens';
    private const MAX_REMEMBERED_SALES = 50;

    private $user;

    public function __construct()
    {
        $this->user = new User();
    }

    public function index()
    {
        // Make sure the session cookie exists before the sale is posted, then release the lock.
        $this->startSession();
        session_write_close();

        // New single-use token for every load of the sales page; it is only recorded once used.
        $saleToken = bin2hex(random_bytes(16));

        // Never serve this page from the browser cache (an old copy would carry a used token).
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $categories = $this->user->getCategories();
        $products = $this->user->getProducts();
        $quickProducts = $this->user->getQuickProducts();
        $this->view('users/index', compact('categories', 'products', 'quickProducts', 'saleToken'));
    }

    public function generateReceipt()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Duplicate-save protection. Runs before anything is written. The session stays
            // locked for the whole request, so a second copy of the same POST waits here
            // until the first one has finished and recorded its order.
            $this->startSession();
            $saleToken = $_POST['sale_token'] ?? '';
            if (!is_string($saleToken) || !preg_match('/^[a-f0-9]{32}$/', $saleToken)) {
                $this->showMessage(
                    409,
                    'Sale not saved',
                    'This sales page is out of date. Please open the sales page again and re-enter the sale. Nothing was saved.',
                    [['/', 'Back to sales page']]
                );
            }
            $saleFingerprint = hash('sha256', serialize([
                $_POST['products'] ?? null,
                $_POST['payment_method'] ?? null,
                $_POST['skip_receipt'] ?? null,
            ]));
            $usedSale = $_SESSION[self::USED_SALE_TOKENS][$saleToken] ?? null;
            if (is_array($usedSale)) {
                $this->handleRepeatedSale($usedSale, $saleFingerprint); // never inserts; exits
            }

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
                // Record the token as used straight away, so a refresh or re-submit cannot insert again.
                $this->rememberSaleToken($saleToken, (int) $orderId, $saleFingerprint);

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

    /**
     * The same sale token arrived again (refresh, double click, back + resubmit).
     * Nothing is inserted: show the receipt that was already saved, or explain why not.
     */
    private function handleRepeatedSale(array $usedSale, $saleFingerprint)
    {
        $orderId = (int) ($usedSale['order_id'] ?? 0);
        $receiptNo = str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
        $links = [['/', 'Back to sales page'], ['/view-order/' . $orderId, 'View receipt #' . $receiptNo]];

        if (!hash_equals((string) ($usedSale['fp'] ?? ''), $saleFingerprint)) {
            // Different items on an already-used page (for example an old copy of the page).
            $this->showMessage(
                409,
                'Sale not saved',
                'This sales page was already used for receipt #' . $receiptNo . '. To enter a new sale, open the sales page again and re-enter it. Nothing new was saved.',
                $links
            );
        }

        if (($_POST['skip_receipt'] ?? '') === '1') {
            header('Location: /');
            exit;
        }

        $order = $this->user->getOrderForEdit($orderId);
        $lines = $order ? $this->user->getOrderDetails($orderId) : [];
        if (!$order || empty($lines)) {
            $this->showMessage(
                200,
                'Sale already saved',
                'This sale was already saved as receipt #' . $receiptNo . '. It was not saved again.',
                $links
            );
        }

        $receiptProducts = [];
        foreach ($lines as $line) {
            $receiptProducts[] = [
                'category' => $line['category'],
                'type' => $line['type'],
                'sub_type' => $line['sub_type'],
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'remarks' => (string) ($line['remarks'] ?? ''),
            ];
        }
        $this->view('users/receipt', [
            'order_id' => $orderId,
            'products' => $receiptProducts,
            'total_price' => (float) $order['total_amount'],
            'payment_method' => $order['payment_method'],
        ]);
        exit;
    }

    private function rememberSaleToken($saleToken, $orderId, $saleFingerprint)
    {
        $used = $_SESSION[self::USED_SALE_TOKENS] ?? [];
        if (!is_array($used)) {
            $used = [];
        }
        $used[$saleToken] = ['order_id' => $orderId, 'fp' => $saleFingerprint, 'at' => time()];
        if (count($used) > self::MAX_REMEMBERED_SALES) {
            $used = array_slice($used, -self::MAX_REMEMBERED_SALES, null, true);
        }
        $_SESSION[self::USED_SALE_TOKENS] = $used;
    }

    private function startSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
            ]);
        }
    }

    /**
     * Show a short message page (no technical details) and stop.
     *
     * @param array $links list of [url, label]
     */
    private function showMessage($status, $title, $message, array $links = [])
    {
        http_response_code($status);
        $this->view('users/message', compact('title', 'message', 'links'));
        exit;
    }

    public function viewOrder($orderId)
    {
        $order = $this->user->getOrderForEdit((int) $orderId);
        if (!$order) {
            $this->orderNotFound();
        }
        $orderDetails = $this->user->getOrderDetails((int) $orderId);
        $this->view('users/order_details', compact('orderDetails', 'order'));
    }

    public function editOrder($orderId)
    {
        $order = $this->user->getOrderForEdit((int) $orderId);
        if (!$order) {
            $this->orderNotFound();
        }

        $form = ['payment_method' => $order['payment_method'], 'lines' => []];
        foreach ($order['lines'] as $line) {
            $form['lines'][(int) $line['id']] = [
                'product_id' => (string) ($line['product_id'] ?? ''),
                'quantity' => (string) $line['quantity'],
                'price' => (string) $line['price'],
                'remarks' => (string) ($line['remarks'] ?? ''),
                'remove' => false,
            ];
        }

        $this->renderEditOrder($order, $form, []);
    }

    public function updateOrder($orderId)
    {
        $order = $this->user->getOrderForEdit((int) $orderId);
        if (!$order) {
            $this->orderNotFound();
        }
        $orderId = (int) $order['id'];

        if (empty($order['lines'])) {
            // Nothing to edit; the view explains this instead of showing a form.
            http_response_code(409);
            $this->renderEditOrder($order, ['payment_method' => $order['payment_method'], 'lines' => []], []);
            return;
        }

        $str = function ($value) {
            return is_string($value) ? trim($value) : '';
        };

        $validProductIds = [];
        foreach ($this->user->getProducts() as $product) {
            $validProductIds[(int) $product['id']] = true;
        }
        $existingIds = array_map('intval', array_column($order['lines'], 'id'));

        $errors = [];
        $paymentMethod = $str($_POST['payment_method'] ?? '');
        if (!in_array($paymentMethod, ['cash', 'qr'], true)) {
            $errors[] = 'Payment method must be Cash or QR.';
        }

        $postedLines = $_POST['lines'] ?? [];
        if (!is_array($postedLines)) {
            $postedLines = [];
        }

        $form = ['payment_method' => $paymentMethod, 'lines' => []];
        $keep = [];
        $removeIds = [];
        $lineNo = 0;

        foreach ($order['lines'] as $line) {
            $lineNo++;
            $rid = (int) $line['id'];
            $posted = $postedLines[$rid] ?? null;
            if (!is_array($posted)) {
                $errors[] = 'The form is out of date. Please reload the page.';
                break;
            }

            // Remarks: stored multi-line remarks use CRLF, and browsers submit textarea
            // line breaks as CRLF. If the submitted text equals the stored text after
            // normalising line breaks, the remarks are "unchanged" and are not written at all.
            $storedRemarks = (string) ($line['remarks'] ?? '');
            $postedRemarks = self::toCrlf(is_string($posted['remarks'] ?? null) ? $posted['remarks'] : '');
            $remarksUnchanged = $postedRemarks === self::toCrlf($storedRemarks);

            $entry = [
                'product_id' => $str($posted['product_id'] ?? ''),
                'quantity' => $str($posted['quantity'] ?? ''),
                'price' => $str($posted['price'] ?? ''),
                'remarks' => $remarksUnchanged ? $storedRemarks : trim($postedRemarks),
                'remove' => ($posted['remove'] ?? '') === '1',
            ];
            $form['lines'][$rid] = $entry;

            if ($entry['remove']) {
                $removeIds[] = $rid;
                continue;
            }

            if (!ctype_digit($entry['product_id']) || !isset($validProductIds[(int) $entry['product_id']])) {
                $errors[] = "Line $lineNo: please choose an existing product.";
            }
            if (!preg_match('/^\d{1,9}$/', $entry['quantity']) || (int) $entry['quantity'] < 1) {
                $errors[] = "Line $lineNo: quantity must be a whole number of 1 or more.";
            }
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $entry['price'])) {
                $errors[] = "Line $lineNo: price must be a number from 0 to 99,999,999.99 with at most 2 decimals.";
            }
            if (!$remarksUnchanged) {
                // Count a line break as one character, as the browser's maxlength does.
                $countable = str_replace("\r\n", "\n", $entry['remarks']);
                $remarksLength = function_exists('mb_strlen') ? mb_strlen($countable, 'UTF-8') : strlen($countable);
                if ($remarksLength > self::MAX_REMARKS_LENGTH) {
                    $errors[] = "Line $lineNo: remarks must be at most " . self::MAX_REMARKS_LENGTH . ' characters.';
                }
            }

            $keep[$rid] = [
                'product_id' => (int) $entry['product_id'],
                'quantity' => (int) $entry['quantity'],
                'price' => $entry['price'],
                'remarks' => $remarksUnchanged ? null : $entry['remarks'], // null = leave stored remarks untouched
            ];
        }

        // Every posted line id must belong to this order.
        foreach (array_keys($postedLines) as $postedId) {
            if (!ctype_digit((string) $postedId) || !in_array((int) $postedId, $existingIds, true)) {
                $errors[] = 'A submitted line does not belong to this order.';
                break;
            }
        }

        if (empty($errors) && count($keep) < 1) {
            $errors[] = 'At least one line must remain. To remove the whole order, use Delete on the Sales page.';
        }

        if (empty($errors)) {
            $saveError = $this->user->updateOrder($orderId, $paymentMethod, $keep, $removeIds);
            if ($saveError === null) {
                header('Location: /view-order/' . $orderId);
                exit;
            }
            $errors[] = $saveError;
        }

        http_response_code(422);
        $this->renderEditOrder($order, $form, array_values(array_unique($errors)));
    }

    /** Normalise any line-break style (CRLF, LF, CR) to CRLF, the convention of the stored data. */
    private static function toCrlf($text)
    {
        return preg_replace('/\r\n|\r|\n/', "\r\n", (string) $text);
    }

    private function renderEditOrder(array $order, array $form, array $errors)
    {
        $products = $this->user->getProducts();
        $this->view('users/edit_order', compact('order', 'form', 'errors', 'products'));
    }

    private function orderNotFound()
    {
        http_response_code(404);
        echo 'Order not found.';
        exit;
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
        $errorMessage = null;
        $parsed = $this->parseReportFilters(
            $_GET['report_type'] ?? 'daily',
            $_GET['date'] ?? null,
            $_GET['year'] ?? null,
            $_GET['month'] ?? null
        );
        if ($parsed === null) {
            $errorMessage = 'The report type or date was not valid, so today\'s daily report is shown instead.';
            $parsed = ['daily', date('Y-m-d')];
        }
        [$reportType, $selectedDate] = $parsed;

        // Range check: only periods from the first sale up to the current period can be shown.
        $range = $this->reportRange($this->user->getSalesPeriods());
        if (!$this->isInReportRange($reportType, $selectedDate, $range)) {
            $unit = $reportType === 'monthly' ? 'month' : ($reportType === 'annual' ? 'year' : 'day');
            $current = $reportType === 'monthly' ? 'this month' : ($reportType === 'annual' ? 'this year' : 'today');
            $errorMessage = 'There are no sales records for that ' . $unit . '. Records start on '
                . date('j F Y', strtotime($range['firstDate'])) . ', so ' . $current . ' is shown instead.';
            $selectedDate = $reportType === 'monthly' ? date('Y-m-01')
                : ($reportType === 'annual' ? date('Y-01-01') : $range['today']);
        }

        // Get daily breakdown for both daily and monthly reports
        if ($reportType == 'daily' || $reportType == 'monthly') {
            $dailyBreakdown = $this->user->getDailyBreakdown($selectedDate, $reportType);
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
            'monthlyTotals' => $monthlyTotals,
            'errorMessage' => $errorMessage,
            // Valid periods for the View / Year / Month controls (first sale .. current period).
            'range' => $range,
        ]);
    }

    /**
     * The periods the Reports page may show: from the first day with sales up to today.
     * With no sales at all, only the current period is valid.
     *
     * @param array $periods getSalesPeriods() rows, oldest first
     * @return array{firstDate: string, today: string, years: int[], months: string[]}
     *         years: newest first, only years with sales plus the current year;
     *         months: 'Y-m', newest first, every month from the first month with sales to this month.
     */
    private function reportRange(array $periods)
    {
        $today = date('Y-m-d');
        $firstDate = $today;
        $years = [(int) date('Y') => true];
        foreach ($periods as $p) {
            if ($p['first_day'] > $today) {
                continue; // a sale dated in the future never moves the range
            }
            if ($p['first_day'] < $firstDate) {
                $firstDate = $p['first_day'];
            }
            $years[(int) $p['year']] = true;
        }
        $years = array_keys($years);
        rsort($years);

        $months = [];
        $end = strtotime(date('Y-m-01'));
        for ($t = strtotime(date('Y-m-01', strtotime($firstDate))); $t <= $end; $t = strtotime('+1 month', $t)) {
            $months[] = date('Y-m', $t);
        }

        return ['firstDate' => $firstDate, 'today' => $today, 'years' => $years, 'months' => array_reverse($months)];
    }

    /** True when the validated period lies between the first sale and the current period. */
    private function isInReportRange($reportType, $selectedDate, array $range)
    {
        switch ($reportType) {
            case 'monthly':
                return in_array(substr($selectedDate, 0, 7), $range['months'], true);
            case 'annual':
                $year = (int) substr($selectedDate, 0, 4);
                return $year >= (int) substr($range['firstDate'], 0, 4) && $year <= (int) date('Y');
            default:
                return $selectedDate >= $range['firstDate'] && $selectedDate <= $range['today'];
        }
    }

    /**
     * Validate report filters as the Reports page sends them.
     * daily: date = Y-m-d; monthly: year = YYYY, month = 1..12; annual: date = YYYY or Y-m-d.
     *
     * @return array{0: string, 1: string}|null [reportType, Y-m-d] or null when invalid
     */
    private function parseReportFilters($reportType, $date, $year = null, $month = null)
    {
        switch (is_string($reportType) ? $reportType : '') {
            case 'daily':
                $date = $date ?? date('Y-m-d');
                return $this->isValidYmd($date) ? ['daily', $date] : null;

            case 'monthly':
                $year = $year ?? date('Y');
                $month = $month ?? date('m');
                if (!$this->isValidYear($year) || !is_string($month) || !preg_match('/^(0?[1-9]|1[0-2])$/', $month)) {
                    return null;
                }
                return ['monthly', sprintf('%s-%02d-01', $year, (int) $month)];

            case 'annual':
                $date = $date ?? date('Y');
                if ($this->isValidYear($date)) {
                    return ['annual', $date . '-01-01'];
                }
                if ($this->isValidYmd($date)) {
                    return ['annual', substr($date, 0, 4) . '-01-01'];
                }
                return null;
        }
        return null;
    }

    private function isValidYmd($value)
    {
        return is_string($value)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && $this->isValidYear($m[1])
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    private function isValidYear($value)
    {
        return is_string($value) && preg_match('/^\d{4}$/', $value) && (int) $value >= 1970 && (int) $value <= 2999;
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
        // The Reports page posts report_type plus the selected period as Y-m-d
        // (monthly: first of the month, annual: 1 January).
        $postedType = $_POST['report_type'] ?? '';
        $postedDate = $_POST['date'] ?? '';
        $parsed = null;
        if ($postedType === 'monthly' && $this->isValidYmd($postedDate)) {
            $parsed = $this->parseReportFilters('monthly', null, substr($postedDate, 0, 4), substr($postedDate, 5, 2));
        } elseif ($postedType === 'daily' || $postedType === 'annual') {
            $parsed = $this->parseReportFilters($postedType, is_string($postedDate) ? $postedDate : '');
        }
        if ($parsed === null) {
            $this->showMessage(
                400,
                'Report not created',
                'The report type or date was not valid, so no PDF was created. Please choose the report again on the Reports page.',
                [['/reports', 'Back to Reports']]
            );
        }
        [$reportType, $selectedDate] = $parsed;

        require_once('../vendor/autoload.php');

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
            $dailyBreakdown = $model->getDailyBreakdown($selectedDate, $reportType);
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
            // The new shortcut's id lets the page show and remove it without reloading (the cart is kept).
            echo json_encode($success
                ? ['success' => true, 'id' => (int) $this->user->getConnection()->lastInsertId()]
                : ['success' => false]);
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
