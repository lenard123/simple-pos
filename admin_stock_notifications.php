<?php
//Guard
require_once '_guards.php';
Guard::adminOnly();

$filter = strtoupper(get('status') ?: 'ACTIVE');
$allowedFilters = ['ACTIVE', 'UNREAD', 'READ', 'RESOLVED', 'ALL'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'ACTIVE';
}

$notifications = $filter === 'ALL'
    ? StockNotification::all()
    : StockNotification::all($filter);

$products = Product::all();
$unreadCount = StockNotification::countUnread();
$activeCount = StockNotification::countActive();
$outOfStockCount = count(array_filter($products, fn($p) => $p->isOutOfStock()));
$lowStockOnlyCount = count(array_filter($products, fn($p) => !$p->isOutOfStock() && $p->isLowStock()));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Point of Sale System :: Manage Stock Notifications</title>
    <link rel="stylesheet" type="text/css" href="./css/main.css">
    <link rel="stylesheet" type="text/css" href="./css/admin.css">
    <link rel="stylesheet" type="text/css" href="./css/util.css">
    <script src="./js/main.js"></script>
</head>
<body>

    <?php require 'templates/admin_header.php' ?>

    <div class="flex">
        <?php require 'templates/admin_navbar.php' ?>
        <main>
            <div class="wrapper">
                <span class="subtitle">Manage Stock Notifications</span>
                <hr/>

                <?php displayFlashMessage('stock_notifications') ?>
                <?php displayFlashMessage('add_stock') ?>

                <div class="summary-grid">
                    <div class="summary-card danger">
                        <div class="summary-card-label">Unread Alerts</div>
                        <div class="summary-card-value"><?= $unreadCount ?></div>
                    </div>
                    <div class="summary-card warning">
                        <div class="summary-card-label">Active Alerts</div>
                        <div class="summary-card-value"><?= $activeCount ?></div>
                    </div>
                    <div class="summary-card danger">
                        <div class="summary-card-label">Out of Stock Products</div>
                        <div class="summary-card-value"><?= $outOfStockCount ?></div>
                    </div>
                    <div class="summary-card warning">
                        <div class="summary-card-label">Low Stock Products</div>
                        <div class="summary-card-value"><?= $lowStockOnlyCount ?></div>
                    </div>
                </div>

                <div class="toolbar">
                    <div class="filter-tabs">
                        <a href="admin_stock_notifications.php?status=ACTIVE" class="filter-tab <?= $filter === 'ACTIVE' ? 'active' : '' ?>">Active</a>
                        <a href="admin_stock_notifications.php?status=UNREAD" class="filter-tab <?= $filter === 'UNREAD' ? 'active' : '' ?>">Unread (<?= $unreadCount ?>)</a>
                        <a href="admin_stock_notifications.php?status=READ" class="filter-tab <?= $filter === 'READ' ? 'active' : '' ?>">Read</a>
                        <a href="admin_stock_notifications.php?status=RESOLVED" class="filter-tab <?= $filter === 'RESOLVED' ? 'active' : '' ?>">Resolved</a>
                        <a href="admin_stock_notifications.php?status=ALL" class="filter-tab <?= $filter === 'ALL' ? 'active' : '' ?>">All</a>
                    </div>

                    <div class="flex gap-16">
                        <a href="api/stock_notification_controller.php?action=scan" class="btn btn-primary btn-sm">Check &amp; Send Low Stock Alerts</a>
                        <?php if ($unreadCount > 0) : ?>
                        <a href="api/stock_notification_controller.php?action=mark_all_read" class="btn btn-outlined btn-sm">Mark All as Read</a>
                        <?php endif; ?>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Stock / Min</th>
                            <th>Severity</th>
                            <th>Alert Message</th>
                            <th>Trigger</th>
                            <th>Status</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($notifications)) : ?>
                            <tr>
                                <td colspan="9" class="text-muted">No stock notifications found for this filter.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($notifications as $notification) : ?>
                                <?php
                                    $rowClass = '';
                                    if ($notification->status !== StockNotification::STATUS_RESOLVED) {
                                        $rowClass = $notification->severity === StockNotification::SEVERITY_OUT_OF_STOCK
                                            ? 'row-out-of-stock'
                                            : 'row-low-stock';
                                    }
                                ?>
                                <tr class="<?= $rowClass ?>">
                                    <td><strong><?= htmlspecialchars($notification->product_name, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($notification->category_name, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $notification->live_quantity ?> / <?= $notification->live_min_stock_level ?></td>
                                    <td>
                                        <?php if ($notification->severity === StockNotification::SEVERITY_OUT_OF_STOCK) : ?>
                                            <span class="badge badge-danger">Out of Stock</span>
                                        <?php else : ?>
                                            <span class="badge badge-warning">Low Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($notification->message, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?= $notification->order_id ? 'Checkout Order #' . $notification->order_id : 'Stock / Threshold Check' ?>
                                    </td>
                                    <td>
                                        <?php if ($notification->status === StockNotification::STATUS_UNREAD) : ?>
                                            <span class="badge badge-danger">Unread</span>
                                        <?php elseif ($notification->status === StockNotification::STATUS_READ) : ?>
                                            <span class="badge badge-neutral">Read</span>
                                        <?php else : ?>
                                            <span class="badge badge-success">Resolved</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($notification->updated_at, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ($notification->status !== StockNotification::STATUS_RESOLVED) : ?>
                                            <a href="#" onclick="addStock(<?= $notification->product_id ?>, 'notifications'); return false;" class="text-green-300">Restock</a>
                                        <?php endif; ?>
                                        <?php if ($notification->status === StockNotification::STATUS_UNREAD) : ?>
                                            <a href="api/stock_notification_controller.php?action=mark_read&id=<?= $notification->id ?>" class="text-primary ml-16">Mark Read</a>
                                        <?php endif; ?>
                                        <a href="api/stock_notification_controller.php?action=delete&id=<?= $notification->id ?>" class="text-red-500 ml-16">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="toolbar mt-16">
                    <div class="section-heading" style="margin: 0;">Minimum Stock Level Settings</div>
                    <form method="POST" action="api/stock_notification_controller.php" class="inline-threshold-form">
                        <input type="hidden" name="action" value="bulk_threshold">
                        <label for="bulk_min_stock">Apply default to all products:</label>
                        <input id="bulk_min_stock" type="number" name="min_stock_level" min="0" value="<?= DEFAULT_MIN_STOCK_LEVEL ?>" required>
                        <button type="submit" class="btn btn-outlined btn-sm">Apply All</button>
                    </form>
                </div>
                <p class="helper-text" style="margin-bottom: 10px;">
                    A low stock alert is automatically sent whenever checkout or inventory updates leave a product's stock at or below its minimum stock level.
                </p>

                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Stock Status</th>
                            <th>Minimum Stock Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product) : ?>
                            <tr>
                                <td><?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($product->category->name, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $product->quantity ?></td>
                                <td>
                                    <?php if ($product->isOutOfStock()) : ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php elseif ($product->isLowStock()) : ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php else : ?>
                                        <span class="badge badge-success">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="api/stock_notification_controller.php" class="inline-threshold-form">
                                        <input type="hidden" name="action" value="update_threshold">
                                        <input type="hidden" name="product_id" value="<?= $product->id ?>">
                                        <input type="number" name="min_stock_level" min="0" value="<?= $product->min_stock_level ?>" required>
                                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>
        </main>
    </div>

</body>
</html>
