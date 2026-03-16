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
        $dateCondition = $this->getDateCondition($reportType, $selectedDate);

        $query = "SELECT 
            COUNT(DISTINCT o.id) as total_orders,
            SUM(o.total_amount) as total_sales
            FROM orders o
            WHERE $dateCondition";

        $stmt = $this->getConnection()->query($query);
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
        $dateCondition = $this->getDateCondition($reportType, $selectedDate);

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

        $stmt = $this->getConnection()->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSalesByPaymentMethod($reportType, $selectedDate)
    {
        $dateCondition = $this->getDateCondition($reportType, $selectedDate);

        // Calculate totals from receipts joined with orders
        $sql = "SELECT 
                    o.payment_method,
                    SUM(r.price) as total_sales
                FROM orders o
                JOIN receipts r ON o.id = r.order_id
                WHERE $dateCondition
                GROUP BY o.payment_method";

        try {
            $stmt = $this->getConnection()->query($sql);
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

    public function getCategorySales($reportType, $selectedDate)
    {
        $dateCondition = $this->getDateCondition($reportType, $selectedDate);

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
            $stmt = $this->getConnection()->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getProductSales($reportType, $selectedDate)
    {
        $dateCondition = $this->getDateCondition($reportType, $selectedDate);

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
            $stmt = $this->getConnection()->query($sql);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $totalSales = array_sum(array_column($results, 'total_sales'));

            foreach ($results as &$result) {
                $result['sales_percentage'] = ($result['total_sales'] / $totalSales) * 100;
            }

            return $results;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    private function getDateCondition($reportType, $selectedDate)
    {
        switch ($reportType) {
            case 'monthly':
                return "DATE_FORMAT(o.created_at, '%Y-%m') = DATE_FORMAT('$selectedDate', '%Y-%m')";
            case 'annual':
                return "YEAR(o.created_at) = YEAR('$selectedDate')";
            default: // daily
                return "DATE(o.created_at) = '$selectedDate'";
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
        try {
            $this->getConnection()->beginTransaction();

            // Delete related records from receipts table first
            $stmt = $this->getConnection()->prepare("DELETE FROM receipts WHERE order_id = :id");
            $stmt->execute([':id' => $id]);

            // Then delete the order
            $stmt = $this->getConnection()->prepare("DELETE FROM orders WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $this->getConnection()->commit();
            return true;
        } catch (Exception $e) {
            $this->getConnection()->rollBack();
            error_log($e->getMessage());
            return false;
        }
    }

    public function getDailyBreakdown($date)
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

            // If it's a monthly report (date is first day of month)
            if (date('d', strtotime($date)) === '01') {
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
