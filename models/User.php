<?php

require_once __DIR__.'/../_init.php';

class User
{
    public $id;
    public $name;
    public $email;
    public $role;
    public $password;


    public function getHomePage() {
        if ($this->role === ROLE_ADMIN) {
            return 'admin_home.php';
        }
        return 'index.php';
    }

    private static $currentUser = null;

    public function __construct($user)
    {
        $this->id = intval($user['id']);
        $this->name = $user['name'];
        $this->email = $user['email'];
        $this->role = $user['role'];
        $this->password = $user['password'];
    }

    public static function getAuthenticatedUser()
    {
        if (!isset($_SESSION['user_id'])) return null;

        if (!static::$currentUser) {
            static::$currentUser = static::find($_SESSION['user_id']);
        }

        return static::$currentUser;
    }

    public static function find($user_id) 
    {
        global $connection;

        $stmt = $connection->prepare("SELECT * FROM `users` WHERE id=:id");
        $stmt->bindParam("id", $user_id);
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);
        
        $result = $stmt->fetchAll();

        if (count($result) >= 1) {
            return new User($result[0]);
        }

        return null;
    }

    public static function findByEmail($email) 
    {
        global $connection;

        $stmt = $connection->prepare("SELECT * FROM `users` WHERE email=:email");
        $stmt->bindParam("email", $email);
        $stmt->execute();
        $stmt->setFetchMode(PDO::FETCH_ASSOC);
        
        $result = $stmt->fetchAll();

        if (count($result) >= 1) {
            return new User($result[0]);
        }

        return null;
    }

    public static function login($email, $password) {
        if (empty($email)) throw new Exception("The email is required");
        if (empty($password)) throw new Exception("The password is required");

        $user = static::findByEmail($email);

        if ($user && $user->password == $password) {
            return $user;
        }

        throw new Exception('Wrong email or password.');
    }

    public static function all()
    {
        global $connection;

        $stmt = $connection->prepare('SELECT * FROM `users` ORDER BY role, name');
        $stmt->execute();

        return array_map(function($item){ return new User($item); }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function add($name, $email, $role, $password)
    {
        global $connection;

        if ($name === '' || strlen($name) > 60) throw new Exception('Name is required (maximum 60 characters).');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 60) throw new Exception('Enter a valid email (maximum 60 characters).');
        if (!in_array($role, [ROLE_ADMIN, ROLE_CASHIER], true)) throw new Exception('Invalid role.');
        if (strlen($password) < 8 || strlen($password) > 60) throw new Exception('Password must be 8 to 60 characters.');
        if (static::findByEmail($email)) throw new Exception('Email already exists.');

        // Stored as plain text to match the existing login() check
        $stmt = $connection->prepare('INSERT INTO `users`(name, email, role, password) VALUES (:name, :email, :role, :password)');
        $stmt->execute(['name' => $name, 'email' => $email, 'role' => $role, 'password' => $password]);
    }

    public function delete()
    {
        global $connection;

        $stmt = $connection->prepare('DELETE FROM `users` WHERE id=:id');
        $stmt->execute(['id' => $this->id]);
    }
}
