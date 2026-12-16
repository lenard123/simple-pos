<?php
//Guard
require_once '_guards.php';
Guard::adminOnly();

$products = Product::all();
$activeAlerts = StockNotification::getActiveAlerts();
$unreadCount = count(array_filter($activeAlerts, fn($a) => $a->status === StockNotification::STATUS_UNREAD));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Point of Sale System :: Home</title>
    <link rel="stylesheet" type="text/css" href="./css/main.css">
    <link rel="stylesheet" type="text/css" href="./css/admin.css">
    <link rel="stylesheet" type="text/css" href="./css/util.css">
    
    <!-- Datatables  Library -->
    <link rel="stylesheet" type="text/css" href="./css/datatable.css">
    <script src="./js/datatable.js"></script>
    <script src="./js/main.js"></script>

</head>
<body>

    <?php require 'templates/admin_header.php' ?>

    <div class="flex">
        <?php require 'templates/admin_navbar.php' ?>
        <main>
            <div class="wrapper">
                <span class="subtitle">Product List</span>
                <hr/>

                <?php displayFlashMessage('delete_product') ?>
                <?php displayFlashMessage('add_stock') ?>

                <?php if (!empty($activeAlerts)) : ?>
                <div class="stock-alert-banner" role="alert">
                    <div class="stock-alert-banner-header">
                        <span class="stock-alert-banner-title">
                            Low Stock Alert (<?= count($activeAlerts) ?> active<?= $unreadCount > 0 ? ", {$unreadCount} unread" : '' ?>)
                        </span>
                        <div class="flex gap-16">
                            <a href="admin_stock_notifications.php" class="btn btn-primary btn-sm">Manage Stock Notifications</a>
                            <?php if ($unreadCount > 0) : ?>
                            <a href="api/stock_notification_controller.php?action=mark_all_read" class="btn btn-outlined btn-sm">Mark All Read</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <ul class="stock-alert-list">
                        <?php foreach (array_slice($activeAlerts, 0, 5) as $alert) : ?>
                        <li>
                            <?php if ($alert->severity === StockNotification::SEVERITY_OUT_OF_STOCK) : ?>
                                <span class="badge badge-danger">OUT OF STOCK</span>
                            <?php else : ?>
                                <span class="badge badge-warning">LOW STOCK</span>
                            <?php endif; ?>
                            <strong><?= htmlspecialchars($alert->product_name, ENT_QUOTES, 'UTF-8') ?></strong>
                            — <?= $alert->live_quantity ?> remaining (min: <?= $alert->live_min_stock_level ?>)
                            <a href="#" onclick="addStock(<?= $alert->product_id ?>); return false;" class="text-green-300 ml-16">Restock Now</a>
                        </li>
                        <?php endforeach; ?>
                        <?php if (count($activeAlerts) > 5) : ?>
                        <li class="text-muted">...and <?= count($activeAlerts) - 5 ?> more alert(s). <a href="admin_stock_notifications.php" class="text-primary">View all</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <table id="productsTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Stocks</th>
                            <th>Min Stock</th>
                            <th>Status</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product) : ?>
                            <?php
                                $rowClass = '';
                                if ($product->isOutOfStock()) {
                                    $rowClass = 'row-out-of-stock';
                                } elseif ($product->isLowStock()) {
                                    $rowClass = 'row-low-stock';
                                }
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td><?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($product->category->name, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $product->quantity ?></td>
                                <td><?= $product->min_stock_level ?></td>
                                <td>
                                    <?php if ($product->isOutOfStock()) : ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php elseif ($product->isLowStock()) : ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php else : ?>
                                        <span class="badge badge-success">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $product->price ?></td>
                                <td>
                                    <a href="#" onclick="addStock(<?= $product->id ?>); return false;" class="text-green-300">Add Stock</a>
                                    <a href="admin_update_item.php?id=<?= $product->id ?>" class="text-primary ml-16">Update</a>
                                    <a href="api/product_controller.php?action=delete&id=<?= $product->id ?>" class="text-red-500 ml-16">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>
        </main>
    </div>

<script type="text/javascript">
var dataTable = new simpleDatatables.DataTable("#productsTable")
</script>


</body>
</html>
