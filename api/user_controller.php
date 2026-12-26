<?php

require_once __DIR__.'/../_init.php';

// Security: only Admin can manage accounts.
// Not using Guard::adminOnly() here because its relative redirect breaks inside /api.
$currentUser = User::getAuthenticatedUser();
if (!$currentUser || $currentUser->role !== ROLE_ADMIN) {
    redirect('../login.php');
}

// Changes are accepted only from our own form (POST + CSRF token)
if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf_token'] ?? '', post('csrf_token'))
    || post('csrf_token') === '') {
    flashMessage('user', 'Invalid request. Please try again.', FLASH_ERROR);
    redirect('../admin_users.php');
}

//Add user
if (post('action') === 'add') {
    try {
        User::add(post('name'), post('email'), post('role'), post('password'));
        flashMessage('user', 'User added successfully.', FLASH_SUCCESS);
    } catch (Exception $ex) {
        flashMessage('user', $ex->getMessage(), FLASH_ERROR);
    }
}

//Delete user
if (post('action') === 'delete') {
    $user = User::find(post('id'));

    if (!$user) {
        flashMessage('user', 'Invalid user', FLASH_ERROR);
    } elseif ($user->id === $currentUser->id) {
        // Also guarantees that at least one Admin always remains
        flashMessage('user', 'You cannot delete your own account.', FLASH_ERROR);
    } else {
        $user->delete();
        flashMessage('user', 'User deleted successfully.', FLASH_SUCCESS);
    }
}

redirect('../admin_users.php');
