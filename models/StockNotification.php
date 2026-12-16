<?php

require_once __DIR__.'/../_init.php';

class StockNotification
{
    public const SEVERITY_LOW_STOCK = 'LOW_STOCK';
    public const SEVERITY_OUT_OF_STOCK = 'OUT_OF_STOCK';

    public const STATUS_UNREAD = 'UNREAD';
    public const STATUS_READ = 'READ';
    public const STATUS_RESOLVED = 'RESOLVED';

    public $id;
    public $product_id;
    public $order_id;
    public $current_quantity;
    public $min_stock_level;
    public $severity;
    public $status;
    public $message;
    public $created_at;
    public $updated_at;
    public $resolved_at;

    public $product_name;
    public $category_name;
    public $live_quantity;
    public $live_min_stock_level;

    public function __construct($data)
    {
        $this->id = intval($data['id']);
        $this->product_id = intval($data['product_id']);
        $this->order_id = isset($data['order_id']) && $data['order_id'] !== null ? intval($data['order_id']) : null;
        $this->current_quantity = intval($data['current_quantity']);
        $this->min_stock_level = intval($data['min_stock_level']);
        $this->severity = $data['severity'];
        $this->status = $data['status'];
        $this->message = $data['message'];
        $this->created_at = $data['created_at'];
        $this->updated_at = $data['updated_at'] ?? $data['created_at'];
        $this->resolved_at = $data['resolved_at'] ?? null;

        $this->product_name = $data['product_name'] ?? '';
        $this->category_name = $data['category_name'] ?? '';
        $this->live_quantity = isset($data['live_quantity']) ? intval($data['live_quantity']) : $this->current_quantity;
        $this->live_min_stock_level = isset($data['live_min_stock_level']) ? intval($data['live_min_stock_level']) : $this->min_stock_level;
    }

    /**
     * Use Case: Send Low Stock Alert
     * Triggered via <<extend>> Checkout Order or <<include>> Manage Stock Notifications.
     */
    public static function sendLowStockAlert(Product $product, ?int $orderId = null): ?StockNotification
    {
        global $connection;

        if (!$product->isLowStock()) {
            static::resolveForProduct($product->id);
            return null;
        }

        $severity = $product->isOutOfStock()
            ? self::SEVERITY_OUT_OF_STOCK
            : self::SEVERITY_LOW_STOCK;

        if ($product->isOutOfStock()) {
            $message = sprintf(
                'OUT OF STOCK: %s has 0 units remaining (minimum level: %d).',
                $product->name,
                $product->min_stock_level
            );
        } else {
            $message = sprintf(
                'LOW STOCK: %s has %d unit(s) remaining (minimum level: %d).',
                $product->name,
                $product->quantity,
                $product->min_stock_level
            );
        }

        // Check for an existing active (unresolved) alert for this product to avoid duplicate spam
        $existingStmt = $connection->prepare(
            "SELECT * FROM stock_notifications
             WHERE product_id = :product_id AND status IN ('UNREAD', 'READ')
             ORDER BY id DESC LIMIT 1"
        );
        $existingStmt->bindParam('product_id', $product->id, PDO::PARAM_INT);
        $existingStmt->execute();
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Re-surface alert as UNREAD if triggered by a new checkout or stock dropped further / severity escalated
            $shouldMarkUnread = (
                $orderId !== null
                || $existing['status'] === self::STATUS_UNREAD
                || $product->quantity < intval($existing['current_quantity'])
                || $severity === self::SEVERITY_OUT_OF_STOCK
            );
            $newStatus = $shouldMarkUnread ? self::STATUS_UNREAD : $existing['status'];

            $updateStmt = $connection->prepare(
                'UPDATE stock_notifications
                 SET order_id = COALESCE(:order_id, order_id),
                     current_quantity = :current_quantity,
                     min_stock_level = :min_stock_level,
                     severity = :severity,
                     status = :status,
                     message = :message,
                     updated_at = NOW(),
                     resolved_at = NULL
                 WHERE id = :id'
            );
            $updateStmt->bindValue('order_id', $orderId, $orderId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $updateStmt->bindParam('current_quantity', $product->quantity, PDO::PARAM_INT);
            $updateStmt->bindParam('min_stock_level', $product->min_stock_level, PDO::PARAM_INT);
            $updateStmt->bindParam('severity', $severity);
            $updateStmt->bindParam('status', $newStatus);
            $updateStmt->bindParam('message', $message);
            $updateStmt->bindParam('id', $existing['id'], PDO::PARAM_INT);
            $updateStmt->execute();

            return static::find($existing['id']);
        }

        $insertStmt = $connection->prepare(
            "INSERT INTO stock_notifications
             (product_id, order_id, current_quantity, min_stock_level, severity, status, message)
             VALUES (:product_id, :order_id, :current_quantity, :min_stock_level, :severity, 'UNREAD', :message)"
        );
        $insertStmt->bindParam('product_id', $product->id, PDO::PARAM_INT);
        $insertStmt->bindValue('order_id', $orderId, $orderId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $insertStmt->bindParam('current_quantity', $product->quantity, PDO::PARAM_INT);
        $insertStmt->bindParam('min_stock_level', $product->min_stock_level, PDO::PARAM_INT);
        $insertStmt->bindParam('severity', $severity);
        $insertStmt->bindParam('message', $message);
        $insertStmt->execute();

        return static::find($connection->lastInsertId());
    }

    public static function resolveForProduct(int $productId): int
    {
        global $connection;

        $stmt = $connection->prepare(
            "UPDATE stock_notifications
             SET status = 'RESOLVED', resolved_at = NOW(), updated_at = NOW()
             WHERE product_id = :product_id AND status IN ('UNREAD', 'READ')"
        );
        $stmt->bindParam('product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount();
    }

    public static function syncForProduct(Product $product, ?int $orderId = null): ?StockNotification
    {
        if ($product->isLowStock()) {
            return static::sendLowStockAlert($product, $orderId);
        }

        static::resolveForProduct($product->id);
        return null;
    }

    public static function syncAllLowStockAlerts(): array
    {
        $products = Product::all();
        $triggered = 0;
        $resolved = 0;

        foreach ($products as $product) {
            if ($product->isLowStock()) {
                static::sendLowStockAlert($product);
                $triggered++;
            } else {
                $resolved += static::resolveForProduct($product->id);
            }
        }

        return [
            'triggered' => $triggered,
            'resolved' => $resolved,
        ];
    }

    public static function find($id): ?StockNotification
    {
        global $connection;

        $stmt = $connection->prepare(
            'SELECT sn.*, p.name AS product_name, p.quantity AS live_quantity, p.min_stock_level AS live_min_stock_level, c.name AS category_name
             FROM stock_notifications sn
             INNER JOIN products p ON sn.product_id = p.id
             INNER JOIN categories c ON p.category_id = c.id
             WHERE sn.id = :id'
        );
        $stmt->bindParam('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $row = $stmt->fetch();
        return $row ? new StockNotification($row) : null;
    }

    public static function all(?string $statusFilter = null): array
    {
        global $connection;

        $where = '';
        $params = [];

        if ($statusFilter === 'ACTIVE') {
            $where = "WHERE sn.status IN ('UNREAD', 'READ')";
        } elseif (in_array($statusFilter, [self::STATUS_UNREAD, self::STATUS_READ, self::STATUS_RESOLVED], true)) {
            $where = 'WHERE sn.status = :status';
            $params['status'] = $statusFilter;
        }

        $sql = "SELECT sn.*, p.name AS product_name, p.quantity AS live_quantity, p.min_stock_level AS live_min_stock_level, c.name AS category_name
                FROM stock_notifications sn
                INNER JOIN products p ON sn.product_id = p.id
                INNER JOIN categories c ON p.category_id = c.id
                {$where}
                ORDER BY
                    CASE sn.status
                        WHEN 'UNREAD' THEN 1
                        WHEN 'READ' THEN 2
                        ELSE 3
                    END ASC,
                    CASE sn.severity
                        WHEN 'OUT_OF_STOCK' THEN 1
                        ELSE 2
                    END ASC,
                    sn.updated_at DESC,
                    sn.id DESC";

        $stmt = $connection->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $rows = $stmt->fetchAll();
        return array_map(fn($row) => new StockNotification($row), $rows);
    }

    public static function getActiveAlerts(): array
    {
        return static::all('ACTIVE');
    }

    public static function getUnreadAlerts(): array
    {
        return static::all(self::STATUS_UNREAD);
    }

    public static function countUnread(): int
    {
        global $connection;

        $stmt = $connection->query("SELECT COUNT(*) FROM stock_notifications WHERE status = 'UNREAD'");
        return intval($stmt->fetchColumn());
    }

    public static function countActive(): int
    {
        global $connection;

        $stmt = $connection->query("SELECT COUNT(*) FROM stock_notifications WHERE status IN ('UNREAD', 'READ')");
        return intval($stmt->fetchColumn());
    }

    public static function markAsRead(int $id): void
    {
        global $connection;

        $stmt = $connection->prepare(
            "UPDATE stock_notifications SET status = 'READ', updated_at = NOW() WHERE id = :id AND status = 'UNREAD'"
        );
        $stmt->bindParam('id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function markAllAsRead(): int
    {
        global $connection;

        $stmt = $connection->prepare(
            "UPDATE stock_notifications SET status = 'READ', updated_at = NOW() WHERE status = 'UNREAD'"
        );
        $stmt->execute();

        return $stmt->rowCount();
    }

    public static function delete(int $id): void
    {
        global $connection;

        $stmt = $connection->prepare('DELETE FROM stock_notifications WHERE id = :id');
        $stmt->bindParam('id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
