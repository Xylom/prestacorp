<?php
session_start();

// Configuration
$db_host = 'localhost';
$db_name = 'prestacorp';
$db_user = 'root';
$db_pass = '2030';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
}
catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

/**
 * Authentication Helpers
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function checkPermission($perm) {
    if ($_SESSION['role'] === 'admin') return true;
    return isset($_SESSION['perms'][$perm]) && $_SESSION['perms'][$perm] == 1;
}

/**
 * Helper to fetch all rows
 */
function fetchAll($sql, $params = [])
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Helper to fetch one row
 */
function fetchOne($sql, $params = [])
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

/**
 * Helper to execute query
 */
function query($sql, $params = [])
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Helper to get last insert id
 */
function lastInsertId()
{
    global $pdo;
    return $pdo->lastInsertId();
}
?>
