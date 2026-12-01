<?php
namespace App\Models;

use App\Core\Model;
use Exception;
use PDO;
use PDOException;


class User extends Model
{
    public function all()
    {
        $stmt = $this->getConnection()->query("SELECT * FROM users"); // Use query() for SELECT statements
        return $stmt->fetchAll(); // Use fetchAll() to get all records
    }

    public function find($id)
    {
        $stmt = $this->getConnection()->prepare("SELECT * FROM users WHERE id = :id"); // Use prepare() for SQL statements with variables
        $stmt->bindParam(':id', $id, \PDO::PARAM_INT); // Use bindParam() to bind variables
        $stmt->execute(); // Use execute() to run the query
        return $stmt->fetch(); // Use fetch() to get a single record
    }

    public function getProducts()
    {
        $sql = "SELECT p.*, c.name as category 
                FROM products p 
                JOIN categories c ON p.category_id = c.id 
                ORDER BY c.name, p.type, p.sub_type";
        $stmt = $this->getConnection()->query($sql);
        return $stmt->fetchAll();
    }

    public function getCategories()
    {
        $sql = "SELECT id, name FROM categories ORDER BY name";
        $stmt = $this->getConnection()->query($sql);
        return $stmt->fetchAll();
    }

    public function getOrCreateProduct($categoryName, $productDetails)
    {
        try {
            // Get category_id from category name
            $sql = "SELECT id FROM categories WHERE name = :name";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':name' => $categoryName]);
            $categoryId = $stmt->fetchColumn();

            if (!$categoryId) {
                return false;
            }

            // Check if product exists with COALESCE to handle NULL sub_types
            $sql = "SELECT id FROM products 
                    WHERE category_id = :category_id 
                    AND type = :type 
                    AND COALESCE(sub_type, '') = COALESCE(:sub_type, '')";

            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([
                ':category_id' => $categoryId,
                ':type' => $productDetails['type'],
                ':sub_type' => $productDetails['sub_type']
            ]);

            $productId = $stmt->fetchColumn();

            if ($productId) {
                return $productId;
            }

            // Create new product if it doesn't exist
            $sql = "INSERT INTO products (category_id, type, sub_type) 
                    VALUES (:category_id, :type, :sub_type)";

            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([
                ':category_id' => $categoryId,
                ':type' => $productDetails['type'],
                ':sub_type' => $productDetails['sub_type']
            ]);

            return $this->getConnection()->lastInsertId();
        } catch (Exception $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function createOrder($totalAmount, $paymentMethod)
    {
        $stmt = $this->getConnection()->prepare(
            "INSERT INTO orders (total_amount, payment_method) VALUES (:total_amount, :payment_method)"
        );
        $stmt->bindParam(':total_amount', $totalAmount, PDO::PARAM_STR);
        $stmt->bindParam(':payment_method', $paymentMethod, PDO::PARAM_STR);

        if ($stmt->execute()) {
            return $this->getConnection()->lastInsertId();
        }
        return null;
    }

    public function saveReceipt($orderId, $productId, $quantity, $price, $remarks)
    {
        try {
            $sql = "INSERT INTO receipts 
                    (order_id, product_id, quantity, price, remarks) 
                    VALUES 
                    (:order_id, :product_id, :quantity, :price, :remarks)";

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindParam(':price', $price, PDO::PARAM_STR);
            $stmt->bindParam(':remarks', $remarks, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function getProduct($id)
    {
        $stmt = $this->getConnection()->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->bindParam(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getReceipts()
    {
        $sql = "SELECT r.*, c.name as category, p.type, p.sub_type, 
                (r.quantity * r.price) as total_price,
                DATE_FORMAT(r.created_at, '%d-%m-%Y %H:%i') as formatted_date
                FROM receipts r 
                JOIN products p ON r.product_id = p.id 
                JOIN categories c ON p.category_id = c.id
                ORDER BY r.created_at DESC";

        $stmt = $this->getConnection()->query($sql);
        return $stmt->fetchAll();
    }

    public function getOrders($date)
    {
        $sql = "SELECT o.*, 
                DATE_FORMAT(o.created_at, '%d-%m-%Y %H:%i') as formatted_date,
                COUNT(r.id) as item_count
                FROM orders o 
                LEFT JOIN receipts r ON o.id = r.order_id 
                WHERE DATE(o.created_at) = :date
                GROUP BY o.id 
                ORDER BY o.created_at DESC";

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':date', $date, \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getOrderDetails($orderId)
    {
        $sql = "SELECT 
                    r.order_id,
                    r.quantity,
                    r.price,
                    r.remarks,
                    r.created_at,
                    c.name as category,
                    p.type,
                    p.sub_type,
                    o.payment_method
                FROM receipts r 
                JOIN products p ON r.product_id = p.id 
                JOIN categories c ON p.category_id = c.id
                JOIN orders o ON r.order_id = o.id
                WHERE r.order_id = :order_id
                ORDER BY r.id";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Order header plus its lines (including receipts.id and product_id) for the edit form.
     * Returns null when the order does not exist.
     */
    public function getOrderForEdit($orderId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, total_amount, payment_method, created_at FROM orders WHERE id = :id"
        );
        $stmt->execute([':id' => (int) $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT r.id, r.product_id, r.quantity, r.price, r.remarks, r.created_at,
                    c.name AS category, p.type, p.sub_type
             FROM receipts r
             LEFT JOIN products p ON r.product_id = p.id
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE r.order_id = :id
             ORDER BY r.id"
        );
        $stmt->execute([':id' => (int) $orderId]);
        $order['lines'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $order;
    }

    /**
     * Update an existing order in place, in ONE transaction on $this->db.
     * Never changes orders.id / orders.created_at, never re-inserts rows.
     *
     * @param int    $orderId
     * @param string $paymentMethod 'cash' or 'qr' (already validated)
     * @param array  $lines         [receiptId => ['product_id'=>int,'quantity'=>int,'price'=>string,'remarks'=>string|null]]
     *                              (remarks null = leave the stored remarks untouched)
     * @param int[]  $removeIds     receipt ids to delete from this order
     * @return string|null          null on success, otherwise a message safe to show
     */
    public function updateOrder($orderId, $paymentMethod, array $lines, array $removeIds)
    {
        $db = $this->db;
        $orderId = (int) $orderId;
        $genericError = 'The order could not be saved. Nothing was changed. Please try again.';

        try {
            // 1. Transactions are only safe on InnoDB.
            $stmt = $db->query(
                "SELECT LOWER(TABLE_NAME) AS t, ENGINE AS e
                 FROM information_schema.TABLES
                 WHERE LOWER(TABLE_SCHEMA) = LOWER(DATABASE()) AND LOWER(TABLE_NAME) IN ('orders', 'receipts')"
            );
            $engines = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $engines[$row['t']] = strtolower((string) $row['e']);
            }
            if (($engines['orders'] ?? '') !== 'innodb' || ($engines['receipts'] ?? '') !== 'innodb') {
                error_log("updateOrder aborted: orders/receipts are not InnoDB (order $orderId)");
                return 'Editing is disabled: the orders/receipts tables do not support transactions (InnoDB required). Nothing was changed.';
            }

            $db->beginTransaction();

            // 2. Lock the order.
            $stmt = $db->prepare("SELECT id FROM orders WHERE id = ? FOR UPDATE");
            $stmt->execute([$orderId]);
            if (!$stmt->fetchColumn()) {
                $this->safeRollBack("updateOrder $orderId");
                return 'Order not found. Nothing was changed.';
            }

            // Lock its lines and make sure the form matches them exactly.
            $stmt = $db->prepare("SELECT id FROM receipts WHERE order_id = ? FOR UPDATE");
            $stmt->execute([$orderId]);
            $current = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $posted = array_merge(array_map('intval', array_keys($lines)), array_map('intval', $removeIds));
            sort($current);
            sort($posted);
            if ($current !== $posted || count($lines) < 1) {
                $this->safeRollBack("updateOrder $orderId");
                return 'This order was changed elsewhere. Please reload the page and try again. Nothing was changed.';
            }

            // Every product must exist.
            $productIds = array_values(array_unique(array_map(fn($l) => (int) $l['product_id'], $lines)));
            $in = implode(',', array_fill(0, count($productIds), '?'));
            $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE id IN ($in)");
            $stmt->execute($productIds);
            if ((int) $stmt->fetchColumn() !== count($productIds)) {
                $this->safeRollBack("updateOrder $orderId");
                return 'A selected product no longer exists. Please reload the page. Nothing was changed.';
            }

            // 3. Update kept lines in place. remarks === null means "unchanged":
            //    the column is not written, so the stored bytes stay exactly as they were.
            $upd = $db->prepare(
                "UPDATE receipts
                 SET product_id = ?, quantity = ?, price = ?, remarks = ?, created_at = created_at
                 WHERE id = ? AND order_id = ?"
            );
            $updKeepRemarks = $db->prepare(
                "UPDATE receipts
                 SET product_id = ?, quantity = ?, price = ?, created_at = created_at
                 WHERE id = ? AND order_id = ?"
            );
            foreach ($lines as $receiptId => $line) {
                if ($line['remarks'] === null) {
                    $updKeepRemarks->execute([
                        (int) $line['product_id'],
                        (int) $line['quantity'],
                        (string) $line['price'],
                        (int) $receiptId,
                        $orderId,
                    ]);
                    continue;
                }
                $upd->execute([
                    (int) $line['product_id'],
                    (int) $line['quantity'],
                    (string) $line['price'],
                    (string) $line['remarks'],
                    (int) $receiptId,
                    $orderId,
                ]);
            }

            // 4. Delete removed lines.
            $del = $db->prepare("DELETE FROM receipts WHERE id = ? AND order_id = ?");
            foreach ($removeIds as $receiptId) {
                $del->execute([(int) $receiptId, $orderId]);
                if ($del->rowCount() !== 1) {
                    throw new \RuntimeException("Expected to delete receipt $receiptId of order $orderId");
                }
            }

            // 5. Recalculate the total on the server; keep id and created_at.
            $stmt = $db->prepare(
                "UPDATE orders
                 SET payment_method = ?,
                     total_amount = (SELECT COALESCE(SUM(price), 0) FROM receipts WHERE order_id = ?),
                     created_at = created_at
                 WHERE id = ?"
            );
            $stmt->execute([$paymentMethod, $orderId, $orderId]);

            // 6. Commit.
            $db->commit();
            return null;
        } catch (\Throwable $e) {
            $this->safeRollBack("updateOrder $orderId");
            error_log("updateOrder failed for order $orderId: " . $e->getMessage());
            return $genericError;
        }
    }

    /**
     * Roll back if a transaction is open; a failing rollback is logged, never thrown.
     */
    private function safeRollBack($context)
    {
        try {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        } catch (\Throwable $e) {
            error_log("Rollback failed ($context): " . $e->getMessage());
        }
    }

    public function getDailySales($date)
    {
        $sql = "SELECT 
                    SUM(r.price) as daily_total,
                    SUM(CASE WHEN o.payment_method = 'cash' THEN r.price ELSE 0 END) as cash_total,
                    SUM(CASE WHEN o.payment_method = 'qr' THEN r.price ELSE 0 END) as qr_total
                FROM receipts r
                JOIN orders o ON r.order_id = o.id
                WHERE DATE(o.created_at) = ?";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([$date]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [['daily_total' => 0, 'cash_total' => 0, 'qr_total' => 0]];
        }
    }

    public function getMonthlyTotals($date)
    {
        $sql = "SELECT 
                    SUM(total_amount) as total,
                    SUM(CASE WHEN payment_method = 'cash' THEN total_amount ELSE 0 END) as cash,
                    SUM(CASE WHEN payment_method = 'qr' THEN total_amount ELSE 0 END) as qr
                FROM orders 
                WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(:date, '%Y-%m')";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':date' => $date]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'total' => $result['total'] ?? 0,
                'cash' => $result['cash'] ?? 0,
                'qr' => $result['qr'] ?? 0
            ];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [
                'total' => 0,
                'cash' => 0,
                'qr' => 0
            ];
        }
    }

    public function getMonthlyTotal()
    {
        $sql = "SELECT 
                SUM(total_amount) as monthly_total
                FROM orders 
                WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
                AND YEAR(created_at) = YEAR(CURRENT_DATE())";

        $stmt = $this->getConnection()->query($sql);
        return $stmt->fetch()['monthly_total'] ?? 0;
    }

    public function addProduct($categoryId, $type, $subType, $price)
    {
        try {
            $query = "INSERT INTO products (category_id, type, sub_type, price) 
                     VALUES (:category_id, :type, :sub_type, :price)";

            $stmt = $this->getConnection()->prepare($query);

            return $stmt->execute([
                ':category_id' => $categoryId,
                ':type' => $type,
                ':sub_type' => $subType,
                ':price' => $price
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function addCategory($name)
    {
        $sql = "INSERT INTO categories (name) VALUES (:name)";
        $stmt = $this->getConnection()->prepare($sql);
        return $stmt->execute([':name' => $name]);
    }

    public function removeProduct($id)
    {
        try {
            // Start transaction
            $this->getConnection()->beginTransaction();

            // Check if product exists in receipts
            $sql = "SELECT COUNT(*) FROM receipts WHERE product_id = :id";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':id' => $id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                // Product is in use, rollback and return false
                $this->getConnection()->rollBack();
                return false;
            }

            // Delete the product
            $sql = "DELETE FROM products WHERE id = :id";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':id' => $id]);

            // Commit transaction
            $this->getConnection()->commit();
            return true;
        } catch (Exception $e) {
            $this->getConnection()->rollBack();
            return false;
        }
    }

    public function removeCategory($id)
    {
        try {
            // Start transaction
            $this->getConnection()->beginTransaction();

            // Check if any products in this category are used in receipts
            $sql = "SELECT COUNT(*) FROM receipts r 
                    JOIN products p ON r.product_id = p.id 
                    WHERE p.category_id = :id";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':id' => $id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                // Category has products in use, rollback and return false
                $this->getConnection()->rollBack();
                return false;
            }

            // Delete products in this category
            $sql = "DELETE FROM products WHERE category_id = :id";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':id' => $id]);

            // Delete the category
            $sql = "DELETE FROM categories WHERE id = :id";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':id' => $id]);

            // Commit transaction
            $this->getConnection()->commit();
            return true;
        } catch (Exception $e) {
            $this->getConnection()->rollBack();
            return false;
        }
    }

    public function getSalesSummary($reportType, $selectedDate)
    {
        [$dateCondition, $dateParams] = $this->getDateCondition($reportType, $selectedDate);

        $query = "SELECT
            COUNT(DISTINCT o.id) as total_orders,
            SUM(o.total_amount) as total_sales
            FROM orders o
            WHERE $dateCondition";

        $stmt = $this->getConnection()->prepare($query);
        $stmt->execute($dateParams);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getProductSalesBreakdown($reportType, $selectedDate)
    {
        // Base query
        $sql = "SELECT 
                    c.name as category,
                    p.type,
                    SUM(r.quantity) as quantity,
                    SUM(r.quantity * r.price) as total_sales
                FROM receipts r
                JOIN products p ON r.product_id = p.id
                JOIN categories c ON p.category_id = c.id
                JOIN orders o ON r.order_id = o.id
                WHERE 1=1";

        // Add date conditions based on report type
        switch ($reportType) {
            case 'daily':
                $sql .= " AND DATE(o.created_at) = :date";
                break;
            case 'monthly':
                $sql .= " AND DATE_FORMAT(o.created_at, '%Y-%m') = DATE_FORMAT(:date, '%Y-%m')";
                break;
            case 'annual':
                $sql .= " AND YEAR(o.created_at) = YEAR(:date)";
                break;
        }

        $sql .= " GROUP BY c.name, p.type ORDER BY total_sales DESC";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':date' => $selectedDate]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculate total sales for percentage calculation
            $totalSales = array_sum(array_column($results, 'total_sales'));

            // Add sales percentage to each result
            foreach ($results as &$result) {
                $result['sales_percentage'] = $totalSales > 0
                    ? ($result['total_sales'] / $totalSales) * 100
                    : 0;
            }

            return $results;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getCategorySalesBreakdown($reportType, $selectedDate)
    {
        [$dateCondition, $dateParams] = $this->getDateCondition($reportType, $selectedDate);

        $query = "SELECT
            c.name as category,
            COUNT(r.id) as order_count,
            SUM(r.quantity) as total_quantity,
            SUM(r.price) as total_sales
            FROM receipts r
            JOIN orders o ON r.order_id = o.id
            JOIN products p ON r.product_id = p.id
            JOIN categories c ON p.category_id = c.id
            WHERE $dateCondition
            GROUP BY c.name
            ORDER BY total_sales DESC";

        $stmt = $this->getConnection()->prepare($query);
        $stmt->execute($dateParams);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSalesByPaymentMethod($reportType, $selectedDate)
    {
        [$dateCondition, $dateParams] = $this->getDateCondition($reportType, $selectedDate);

        // Calculate totals from receipts joined with orders
        $sql = "SELECT 
                    o.payment_method,
                    SUM(r.price) as total_sales
                FROM orders o
                JOIN receipts r ON o.id = r.order_id
                WHERE $dateCondition
                GROUP BY o.payment_method";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($dateParams);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $salesByMethod = [
                'cash' => 0,
                'qr' => 0
            ];

            foreach ($results as $row) {
                $method = strtolower($row['payment_method']);
                if (isset($salesByMethod[$method])) {
                    $salesByMethod[$method] = floatval($row['total_sales']);
                }
            }

            return $salesByMethod;
        } catch (PDOException $e) {
            error_log("Error in getSalesByPaymentMethod: " . $e->getMessage());
            return ['cash' => 0, 'qr' => 0];
        }
    }

    /**
     * READ-ONLY. The months that have sales, oldest first, as
     * [['year' => 2025, 'month' => 9, 'first_day' => '2025-09-09'], ...].
     * Same tables and joins as getCategorySales() (whose SUM is the page's Total Sales).
     * Plain SQL for MariaDB 10.4 and MySQL 8 (ONLY_FULL_GROUP_BY safe); no user input.
     */
    public function getSalesPeriods()
    {
        $sql = "SELECT YEAR(o.created_at) AS y,
                       MONTH(o.created_at) AS m,
                       MIN(DATE(o.created_at)) AS first_day
                FROM receipts r
                JOIN products p ON r.product_id = p.id
                JOIN categories c ON p.category_id = c.id
                JOIN orders o ON r.order_id = o.id
                GROUP BY YEAR(o.created_at), MONTH(o.created_at)
                ORDER BY y, m";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute();
            $periods = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $periods[] = ['year' => (int) $row['y'], 'month' => (int) $row['m'], 'first_day' => (string) $row['first_day']];
            }
            return $periods;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getCategorySales($reportType, $selectedDate)
    {
        [$dateCondition, $dateParams] = $this->getDateCondition($reportType, $selectedDate);

        $sql = "SELECT 
                    c.name as category,
                    COUNT(r.id) as order_count,
                    SUM(r.quantity) as total_quantity,
                    SUM(r.price) as total_sales
                FROM receipts r
                JOIN products p ON r.product_id = p.id
                JOIN categories c ON p.category_id = c.id
                JOIN orders o ON r.order_id = o.id
                WHERE $dateCondition
                GROUP BY c.name
                ORDER BY total_sales DESC";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($dateParams);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getProductSales($reportType, $selectedDate)
    {
        [$dateCondition, $dateParams] = $this->getDateCondition($reportType, $selectedDate);

        $sql = "SELECT 
                    c.name as category,
                    p.type,
                    COUNT(r.id) as type_count,
                    SUM(r.quantity) as quantity,
                    SUM(r.price) as total_sales
                FROM receipts r
                JOIN products p ON r.product_id = p.id
                JOIN categories c ON p.category_id = c.id
                JOIN orders o ON r.order_id = o.id
                WHERE $dateCondition
                GROUP BY c.name, p.type
                ORDER BY total_sales DESC";

        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($dateParams);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $totalSales = array_sum(array_column($results, 'total_sales'));

            foreach ($results as &$result) {
                $result['sales_percentage'] = $totalSales > 0 ? ($result['total_sales'] / $totalSales) * 100 : 0;
            }
            unset($result);

            return $results;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * SQL condition on o.created_at for a report period, with its bound parameters.
     * The date is never placed into the SQL text.
     *
     * @return array{0: string, 1: array}
     */
    private function getDateCondition($reportType, $selectedDate)
    {
        switch ($reportType) {
            case 'monthly':
                return ["DATE_FORMAT(o.created_at, '%Y-%m') = DATE_FORMAT(?, '%Y-%m')", [(string) $selectedDate]];
            case 'annual':
                return ["YEAR(o.created_at) = YEAR(?)", [(string) $selectedDate]];
            default: // daily
                return ["DATE(o.created_at) = ?", [(string) $selectedDate]];
        }
    }

    public function updateCategory($id, $name)
    {
        $query = "UPDATE categories SET name = :name WHERE id = :id";
        $stmt = $this->getConnection()->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $name
        ]);
    }

    public function updateProduct($id, $type, $subType)
    {
        try {
            $query = "UPDATE products 
                     SET type = :type, 
                         sub_type = :sub_type 
                     WHERE id = :id";

            $stmt = $this->getConnection()->prepare($query);

            return $stmt->execute([
                ':id' => $id,
                ':type' => $type,
                ':sub_type' => $subType ?: null
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function getTypesByCategory($category)
    {
        $query = "SELECT DISTINCT p.type 
                  FROM products p 
                  JOIN categories c ON p.category_id = c.id 
                  WHERE c.name = :category 
                  ORDER BY p.type";

        $stmt = $this->getConnection()->prepare($query);
        $stmt->execute([':category' => $category]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSubtypesByCategoryAndType($category, $type)
    {
        $query = "SELECT DISTINCT p.sub_type 
                  FROM products p 
                  JOIN categories c ON p.category_id = c.id 
                  WHERE c.name = :category AND p.type = :type 
                  ORDER BY p.sub_type";

        $stmt = $this->getConnection()->prepare($query);
        $stmt->execute([
            ':category' => $category,
            ':type' => $type
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function removeOrder($id)
    {
        $db = $this->db;
        $id = (int) $id;

        try {
            $db->beginTransaction();

            // Same lock order as updateOrder(): the order row first, then its lines.
            $stmt = $db->prepare("SELECT id FROM orders WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $id]);
            $stmt->fetchAll();
            $stmt = $db->prepare("SELECT id FROM receipts WHERE order_id = :id FOR UPDATE");
            $stmt->execute([':id' => $id]);
            $stmt->fetchAll();

            // Delete related records from receipts table first
            $stmt = $db->prepare("DELETE FROM receipts WHERE order_id = :id");
            $stmt->execute([':id' => $id]);

            // Then delete the order
            $stmt = $db->prepare("DELETE FROM orders WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->safeRollBack("removeOrder $id");
            error_log("removeOrder failed for order $id: " . $e->getMessage());
            return false;
        }
    }

    public function getDailyBreakdown($date, $reportType = 'daily')
    {
        try {
            $sql = "SELECT 
                        o.id as receipt_id,
                        o.total_amount,
                        o.created_at,
                        DATE(o.created_at) as sale_date,
                        GROUP_CONCAT(DISTINCT CONCAT(c.name, ': ', p.type) SEPARATOR ', ') as product_types
                    FROM orders o
                    LEFT JOIN receipts r ON o.id = r.order_id
                    LEFT JOIN products p ON r.product_id = p.id
                    LEFT JOIN categories c ON p.category_id = c.id
                    WHERE ";

            // Whole month only for the monthly report; a daily report on the 1st is still one day.
            if ($reportType === 'monthly') {
                $sql .= "DATE_FORMAT(o.created_at, '%Y-%m') = DATE_FORMAT(:date, '%Y-%m')";
            } else {
                // For daily report
                $sql .= "DATE(o.created_at) = DATE(:date)";
            }

            $sql .= " GROUP BY o.id, o.total_amount, o.created_at
                      ORDER BY o.created_at ASC";

            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute([':date' => $date]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // Quick Products methods
    public function getQuickProducts()
    {
        try {
            $sql = "SELECT * FROM quick_products ORDER BY id";
            $stmt = $this->getConnection()->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function addQuickProduct($category, $type, $subtype, $quantity, $price, $label)
    {
        try {
            $sql = "INSERT INTO quick_products (category, type, subtype, quantity, price, label) 
                    VALUES (:category, :type, :subtype, :quantity, :price, :label)";
            $stmt = $this->getConnection()->prepare($sql);
            return $stmt->execute([
                ':category' => $category,
                ':type' => $type,
                ':subtype' => $subtype,
                ':quantity' => $quantity,
                ':price' => $price,
                ':label' => $label
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function removeQuickProduct($id)
    {
        try {
            $sql = "DELETE FROM quick_products WHERE id = :id";
            $stmt = $this->getConnection()->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
