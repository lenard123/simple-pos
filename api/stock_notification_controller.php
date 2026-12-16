<?php

require_once __DIR__.'/../_init.php';

$currentUser = User::getAuthenticatedUser();
if (!$currentUser || $currentUser->role !== ROLE_ADMIN) {
    redirect('../login.php');
}

$action = get('action') ?: post('action');

if ($action === 'mark_read') {
    $id = intval(get('id') ?: post('id'));
    if ($id > 0) {
        StockNotification::markAsRead($id);
        flashMessage('stock_notifications', 'Notification marked as read.', FLASH_SUCCESS);
    }
    redirect('../admin_stock_notifications.php');
}

if ($action === 'mark_all_read') {
    $count = StockNotification::markAllAsRead();
    flashMessage(
        'stock_notifications',
        $count > 0 ? "Marked {$count} notification(s) as read." : 'No unread notifications to mark.',
        FLASH_SUCCESS
    );
    redirect('../admin_stock_notifications.php');
}

if ($action === 'delete') {
    $id = intval(get('id') ?: post('id'));
    if ($id > 0) {
        StockNotification::delete($id);
        flashMessage('stock_notifications', 'Notification deleted.', FLASH_SUCCESS);
    }
    redirect('../admin_stock_notifications.php');
}

if ($action === 'scan') {
    $summary = StockNotification::syncAllLowStockAlerts();
    flashMessage(
        'stock_notifications',
        sprintf(
            'Low stock check complete: %d low-stock alert(s) active, %d alert(s) resolved.',
            $summary['triggered'],
            $summary['resolved']
        ),
        FLASH_SUCCESS
    );
    redirect('../admin_stock_notifications.php');
}

if ($action === 'update_threshold') {
    $productId = intval(post('product_id'));
    $minStockLevel = post('min_stock_level');

    if ($productId <= 0 || $minStockLevel === '' || !is_numeric($minStockLevel) || intval($minStockLevel) < 0) {
        flashMessage('stock_notifications', 'Minimum stock level must be 0 or greater.', FLASH_ERROR);
        redirect('../admin_stock_notifications.php');
    }

    $product = Product::find($productId);
    if (!$product) {
        flashMessage('stock_notifications', 'Product not found.', FLASH_ERROR);
        redirect('../admin_stock_notifications.php');
    }

    $product->min_stock_level = intval($minStockLevel);
    $product->update();

    $alert = StockNotification::syncForProduct($product);

    $msg = sprintf(
        'Minimum stock level for "%s" updated to %d.',
        htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8'),
        $product->min_stock_level
    );
    if ($alert !== null) {
        $msg .= ' A low stock alert has been triggered.';
    }

    flashMessage('stock_notifications', $msg, FLASH_SUCCESS);
    redirect('../admin_stock_notifications.php');
}

if ($action === 'bulk_threshold') {
    $minStockLevel = post('min_stock_level');

    if ($minStockLevel === '' || !is_numeric($minStockLevel) || intval($minStockLevel) < 0) {
        flashMessage('stock_notifications', 'Default minimum stock level must be 0 or greater.', FLASH_ERROR);
        redirect('../admin_stock_notifications.php');
    }

    $level = intval($minStockLevel);
    $stmt = $connection->prepare('UPDATE products SET min_stock_level = :level');
    $stmt->bindParam('level', $level, PDO::PARAM_INT);
    $stmt->execute();

    $summary = StockNotification::syncAllLowStockAlerts();

    flashMessage(
        'stock_notifications',
        sprintf(
            'All product thresholds updated to %d (%d low-stock alert(s) active, %d resolved).',
            $level,
            $summary['triggered'],
            $summary['resolved']
        ),
        FLASH_SUCCESS
    );
    redirect('../admin_stock_notifications.php');
}

redirect('../admin_stock_notifications.php');
