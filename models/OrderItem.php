<?php 

require_once __DIR__.'/../_init.php';

class OrderItem 
{
    public $id;
    public $order_id;
    public $product_id;
    public $quantity;
    public $price;
    public $product_name;

    public function __construct($data)
    {
        $this->id = intval($data['id']);
        $this->order_id = intval($data['order_id']);
        $this->product_id = intval($data['product_id']);
        $this->quantity = intval($data['quantity']);
        $this->price = floatval($data['price']);
        $this->product_name = $data['product_name'];
    }

    /**
     * Add an order item safely with stock-below-zero protection and
     * <<extend>> Send Low Stock Alert when stock falls at or below min_stock_level.
     *
     * @return StockNotification|null Triggered low stock alert, if any.
     */
    public static function add($orderId, $item)
    {
        global $connection;

        $productId = intval($item['id'] ?? 0);
        $requestedQty = intval($item['quantity'] ?? 0);

        if ($productId <= 0 || $requestedQty <= 0) {
            throw new InvalidArgumentException('Invalid product or quantity in cart.');
        }

        $product = Product::findForUpdate($productId);

        if (!$product) {
            throw new RuntimeException('Selected product no longer exists.');
        }

        if ($product->quantity < $requestedQty) {
            throw new RuntimeException(
                sprintf(
                    'Insufficient stock for "%s". Available: %d, requested: %d.',
                    $product->name,
                    $product->quantity,
                    $requestedQty
                )
            );
        }

        // Atomic stock deduction guarantees stock can never fall below zero
        if (!Product::deductStock($product->id, $requestedQty)) {
            throw new RuntimeException(
                sprintf('Unable to complete checkout: "%s" does not have enough stock.', $product->name)
            );
        }

        $stmt = $connection->prepare(
            'INSERT INTO `order_items`(order_id, product_id, quantity, price) VALUES (:order_id, :product_id, :quantity, :price)'
        );
        $stmt->bindParam('order_id', $orderId, PDO::PARAM_INT);
        $stmt->bindParam('product_id', $product->id, PDO::PARAM_INT);
        $stmt->bindParam('quantity', $requestedQty, PDO::PARAM_INT);
        $stmt->bindParam('price', $product->price);
        $stmt->execute();

        $product->quantity -= $requestedQty;

        // <<extend>> Checkout Order -> Send Low Stock Alert
        if ($product->isLowStock()) {
            return StockNotification::sendLowStockAlert($product, intval($orderId));
        }

        return null;
    }

    /**
     * Process an entire checkout atomically inside a DB transaction.
     * Aggregates duplicate product entries and locks rows in deterministic order.
     *
     * @return array{order: Order, alerts: StockNotification[]}
     */
    public static function checkout($userId, array $cartItems): array
    {
        global $connection;

        if (empty($cartItems)) {
            throw new InvalidArgumentException('Cart is empty. Please add at least one product.');
        }

        // Aggregate duplicate product IDs so split lines cannot bypass stock validation
        $aggregated = [];
        foreach ($cartItems as $item) {
            $productId = intval($item['id'] ?? 0);
            $qty = intval($item['quantity'] ?? 0);

            if ($productId <= 0 || $qty <= 0) {
                throw new InvalidArgumentException('All cart items must have a valid product and positive quantity.');
            }

            if (!isset($aggregated[$productId])) {
                $aggregated[$productId] = ['id' => $productId, 'quantity' => 0];
            }
            $aggregated[$productId]['quantity'] += $qty;
        }

        // Lock products in consistent ID order to prevent deadlocks
        ksort($aggregated);

        $startedTransaction = !$connection->inTransaction();
        if ($startedTransaction) {
            $connection->beginTransaction();
        }

        try {
            $order = Order::create($userId);
            $alerts = [];

            foreach ($aggregated as $item) {
                $alert = static::add($order->id, $item);
                if ($alert !== null) {
                    $alerts[] = $alert;
                }
            }

            if ($startedTransaction) {
                $connection->commit();
            }

            return [
                'order' => $order,
                'alerts' => $alerts,
            ];
        } catch (Throwable $e) {
            if ($startedTransaction && $connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $e;
        }
    }

    public static function all()
    {
        global $connection;

        $stmt = $connection->prepare('
            SELECT 
                order_items.*, 
                products.name as product_name
            FROM order_items
            INNER JOIN products
            ON order_items.product_id = products.id
        ');
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $result = $stmt->fetchAll();

        $result = array_map(fn($item) => new OrderItem($item), $result);

        return $result;

    }
}
