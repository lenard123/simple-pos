<?php
//Guard
require_once '_guards.php';
Guard::adminOnly();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$currentUser = User::getAuthenticatedUser();
$users = User::all();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Point of Sale System :: Users</title>
    <link rel="stylesheet" type="text/css" href="./css/main.css">
    <link rel="stylesheet" type="text/css" href="./css/admin.css">
    <link rel="stylesheet" type="text/css" href="./css/util.css">
</head>
<body>

    <?php require 'templates/admin_header.php' ?>

    <div class="flex">
        <?php require 'templates/admin_navbar.php' ?>
        <main>
            <div class="flex">
                <div class="category-form">
                    <span class="subtitle">Add User / Cashier</span>
                    <hr/>

                    <div class="card">
                        <div class="card-content">
                            <form method="POST" action="api/user_controller.php">
                                <input type="hidden" name="action" value="add" />
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>" />

                                <div class="form-control">
                                    <label>Name</label>
                                    <input type="text" name="name" maxlength="60" required />
                                </div>
                                <div class="form-control mt-16">
                                    <label>Email</label>
                                    <input type="email" name="email" maxlength="60" required />
                                </div>
                                <div class="form-control mt-16">
                                    <label>Role</label>
                                    <select name="role">
                                        <option value="<?= ROLE_CASHIER ?>">Cashier</option>
                                        <option value="<?= ROLE_ADMIN ?>">Admin</option>
                                    </select>
                                </div>
                                <div class="form-control mt-16">
                                    <label>Password</label>
                                    <input type="password" name="password" minlength="8" maxlength="60" autocomplete="new-password" required />
                                </div>

                                <div class="mt-16">
                                    <button class="btn btn-primary w-full" type="submit">Add User</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="category-table">
                    <span class="subtitle">User List</span>
                    <hr/>

                    <?php displayFlashMessage('user') ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user) : ?>
                            <tr>
                                <td><?= htmlspecialchars($user->name) ?></td>
                                <td><?= htmlspecialchars($user->email) ?></td>
                                <td><?= htmlspecialchars($user->role) ?></td>
                                <td>
                                    <?php if ($user->id === $currentUser->id) : ?>
                                        (You)
                                    <?php else : ?>
                                        <form method="POST" action="api/user_controller.php" onsubmit="return confirm('Delete this account?')">
                                            <input type="hidden" name="action" value="delete" />
                                            <input type="hidden" name="id" value="<?= $user->id ?>" />
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>" />
                                            <button class="btn text-red-500" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
