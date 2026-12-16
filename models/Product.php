<?php

require_once __DIR__.'/../_init.php';

class Product 
{
    public $id;
    public $name;
    public $category_id;
    public $quantity;
    public $min_stock_level;
    public $price;
    public $category;

    public function __construct($product)
    {
        $this->category = $this->getCategory($product);
        $this->id = intval($product['id']);
        $this->name = $product['name'];
        $this->category_id = intval($product['category_id']);
        $this->quantity = intval($product['quantity']);
        $this->min_stock_level = isset($product['min_stock_level'])
            ? intval($product['min_stock_level'])
            : DEFAULT_MIN_STOCK_LEVEL;
        $this->price = floatval($product['price']);
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->min_stock_level;
    }

    public function getStockStatus(): string
    {
        if ($this->isOutOfStock()) {
            return 'OUT_OF_STOCK';
        }
        if ($this->isLowStock()) {
            return 'LOW_STOCK';
        }
        return 'IN_STOCK';
    }

    public function update()
    {
        global $connection;

        if ($this->quantity < 0) {
            throw new InvalidArgumentException('Stock quantity cannot be negative.');
        }

        if ($this->min_stock_level < 0) {
            throw new InvalidArgumentException('Minimum stock level cannot be negative.');
        }

        $stmt = $connection->prepare(
            'UPDATE products SET name=:name, category_id=:category_id, quantity=:quantity, min_stock_level=:min_stock_level, price=:price WHERE id=:id'
        );
        $stmt->bindParam('name', $this->name);
        $stmt->bindParam('category_id', $this->category_id, PDO::PARAM_INT);
        $stmt->bindParam('quantity', $this->quantity, PDO::PARAM_INT);
        $stmt->bindParam('min_stock_level', $this->min_stock_level, PDO::PARAM_INT);
        $stmt->bindParam('price', $this->price);
        $stmt->bindParam('id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete() {
        global $connection;

        $stmt = $connection->prepare('DELETE FROM `products` WHERE id=:id');
        $stmt->bindParam('id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function getCategory($product)
    {
        if (isset($product['category_name'])) {
            return new Category([
                'id' => $product['category_id'],
                'name' => $product['category_name']
            ]);
        }

        return Category::find($product['category_id']);
    }

    public static function all()
    {
        global $connection;

        $stmt = $connection->prepare('SELECT products.*, categories.name as category_name FROM products INNER JOIN categories ON products.category_id = categories.id');
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $result = $stmt->fetchAll();

        $result = array_map(fn($item) => new Product($item), $result);

        return $result;
    }

    public static function getLowStockProducts()
    {
        global $connection;

        $stmt = $connection->prepare(
            'SELECT products.*, categories.name as category_name
             FROM products
             INNER JOIN categories ON products.category_id = categories.id
             WHERE products.quantity <= products.min_stock_level
             ORDER BY products.quantity ASC, products.name ASC'
        );
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $result = $stmt->fetchAll();

        return array_map(fn($item) => new Product($item), $result);
    }

    public static function find($id)
    {
        global $connection;

        $stmt = $connection->prepare('SELECT products.*, categories.name as category_name FROM products INNER JOIN categories ON products.category_id = categories.id WHERE products.id=:id');
        $stmt->bindParam('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $result = $stmt->fetchAll();

        if (count($result) >= 1) {
            return new Product($result[0]);
        }

        return null;
    }

    public static function findForUpdate($id)
    {
        global $connection;

        $stmt = $connection->prepare(
            'SELECT products.*, categories.name as category_name
             FROM products
             INNER JOIN categories ON products.category_id = categories.id
             WHERE products.id=:id
             FOR UPDATE'
        );
        $stmt->bindParam('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $result = $stmt->fetchAll();

        if (count($result) >= 1) {
            return new Product($result[0]);
        }

        return null;
    }

    public static function deductStock($id, $quantity): bool
    {
        global $connection;

        $qty = intval($quantity);
        if ($qty <= 0) {
            return false;
        }

        $stmt = $connection->prepare(
            'UPDATE products SET quantity = quantity - :deduct_qty WHERE id = :id AND quantity >= :min_qty'
        );
        $stmt->bindParam('deduct_qty', $qty, PDO::PARAM_INT);
        $stmt->bindParam('min_qty', $qty, PDO::PARAM_INT);
        $stmt->bindParam('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() === 1;
    }

    public static function add($name, $category_id, $quantity, $price, $min_stock_level = DEFAULT_MIN_STOCK_LEVEL)
    {
        global $connection;

        $quantity = intval($quantity);
        $min_stock_level = intval($min_stock_level);

        if ($quantity < 0) {
            throw new InvalidArgumentException('Stock quantity cannot be negative.');
        }

        if ($min_stock_level < 0) {
            throw new InvalidArgumentException('Minimum stock level cannot be negative.');
        }

        $sql_command = 'INSERT INTO products (name, category_id, quantity, min_stock_level, price) VALUES (:name, :category_id, :quantity, :min_stock_level, :price)';
        $stmt = $connection->prepare($sql_command);
        $stmt->bindParam('name', $name);
        $stmt->bindParam('category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindParam('quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam('min_stock_level', $min_stock_level, PDO::PARAM_INT);
        $stmt->bindParam('price', $price);
        $stmt->execute();

        return static::find($connection->lastInsertId());
    }
}
