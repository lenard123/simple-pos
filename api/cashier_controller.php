<?php

require_once __DIR__.'/../_init.php';

$currentUser = User::getAuthenticatedUser();
if (!$currentUser || $currentUser->role !== ROLE_CASHIER) {
    redirect('../login.php');
}

if (post('action') === 'proccess_order') {
    $cartItems = isset($_POST['cart_item']) && is_array($_POST['cart_item'])
        ? $_POST['cart_item']
        : [];

    try {
        $result = OrderItem::checkout($currentUser->id, $cartItems);

        flashMessage('transaction', 'Successful transaction.', FLASH_SUCCESS);

        if (!empty($result['alerts'])) {
            $names = array_map(
                fn($alert) => htmlspecialchars($alert->product_name, ENT_QUOTES, 'UTF-8') . ' (' . $alert->current_quantity . ' left)',
                $result['alerts']
            );
            flashMessage(
                'stock_alert',
                'Low stock alert sent to Admin for: ' . implode(', ', $names),
                FLASH_WARNING
            );
        }
    } catch (Throwable $e) {
        flashMessage(
            'transaction',
            htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'),
            FLASH_ERROR
        );
    }

    redirect('../index.php');
}
