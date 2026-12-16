<?php
require_once __DIR__.'/../_init.php';

$currentUser = User::getAuthenticatedUser();
if (!$currentUser || $currentUser->role !== ROLE_ADMIN) {
    redirect('../login.php');
}

if (get('action') === 'add') {
    $name = post('name');
    $category_id = post('category_id');
    $quantity = intval(post('quantity'));
    $price = floatval(post('price'));
    $min_stock_level = post('min_stock_level') !== ''
        ? intval(post('min_stock_level'))
        : DEFAULT_MIN_STOCK_LEVEL;

    if ($quantity < 0 || $min_stock_level < 0) {
        flashMessage('add_product', 'Quantity and minimum stock level cannot be negative.', FLASH_ERROR);
        redirect('../admin_add_item.php');
    }

    try {
        $product = Product::add($name, $category_id, $quantity, $price, $min_stock_level);
        if ($product) {
            StockNotification::syncForProduct($product);
        }
        flashMessage('add_product', 'Product added successfully.', FLASH_SUCCESS);
    } catch (Exception $ex) {
        flashMessage('add_product', 'An error occurred while adding the product.', FLASH_ERROR);
    }
    redirect('../admin_add_item.php');
}

if (get('action') === 'delete') {
    $id = get('id');

    Product::find($id)?->delete();

    flashMessage('delete_product', 'Product deleted successfully.', FLASH_SUCCESS);
    redirect('../admin_home.php');
}

if (get('action') === 'update') {
    $product = Guard::hasModel(Product::class);
    $min_stock_level = post('min_stock_level') !== ''
        ? intval(post('min_stock_level'))
        : $product->min_stock_level;

    if ($min_stock_level < 0) {
        flashMessage('update_product', 'Minimum stock level cannot be negative.', FLASH_ERROR);
        redirect('../admin_update_item.php?id='.$product->id);
    }

    $product->name = post('name');
    $product->category_id = intval(post('category_id'));
    $product->price = floatval(post('price'));
    $product->min_stock_level = $min_stock_level;
    $product->update();

    StockNotification::syncForProduct($product);

    flashMessage('update_product', 'Product updated successfully', FLASH_SUCCESS);
    redirect('../admin_update_item.php?id='.$product->id);
}

if (get('action') === 'add_stock') {
    $product = Guard::hasModel(Product::class);
    $addedQty = intval(get('quantity'));
    $redirectTarget = get('return_to') === 'notifications'
        ? '../admin_stock_notifications.php'
        : '../admin_home.php';

    if ($addedQty <= 0) {
        flashMessage('add_stock', 'Restock quantity must be greater than zero.', FLASH_ERROR);
        redirect($redirectTarget);
    }

    $product->quantity += $addedQty;
    $product->update();

    StockNotification::syncForProduct($product);

    flashMessage('add_stock', 'Stock quantity updated successfully.', FLASH_SUCCESS);
    redirect($redirectTarget);
}
