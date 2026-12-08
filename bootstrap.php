<?php
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params(array('path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'));
} else {
    session_set_cookie_params(0, '/', '', $secure, true);
}
session_start();
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');

function database()
{
    static $pdo;
    if ($pdo === null) {
        $host = getenv('CHAT_DB_HOST') ?: 'localhost';
        $name = getenv('CHAT_DB_NAME') ?: 'tapsyrma_db';
        $user = getenv('CHAT_DB_USER') ?: 'root';
        $password = getenv('CHAT_DB_PASSWORD') ?: '';
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $password, array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ));
        } catch (PDOException $error) {
            header('HTTP/1.1 503 Service Unavailable');
            exit('Дерекқорға қосылу мүмкін болмады.');
        }
    }
    return $pdo;
}

function escape($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function input($key)
{
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
        return '';
    }
    return PHP_VERSION_ID < 50400 && get_magic_quotes_gpc() ? stripslashes($_POST[$key]) : $_POST[$key];
}

function token()
{
    if (!isset($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(secureBytes(32));
    }
    return $_SESSION['token'];
}

function requirePost()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        header('HTTP/1.1 405 Method Not Allowed');
        exit;
    }
    if (!secureEquals(token(), input('token'))) {
        header('HTTP/1.1 403 Forbidden');
        exit('Бетті жаңартып, қайта көріңіз.');
    }
}

function redirect($target)
{
    header('Location: ' . $target, true, 303);
    exit;
}

function userId()
{
    if (!isset($_SESSION['user_id'])) {
        redirect('auth.php');
    }
    return (int) $_SESSION['user_id'];
}

function recipient($value, $currentUser)
{
    $id = filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    if (!$id || $id === $currentUser) {
        return null;
    }
    $query = database()->prepare('SELECT id, display_name, username FROM chat_users WHERE id = ?');
    $query->execute(array($id));
    return $query->fetch() ?: null;
}

function secureBytes($length)
{
    if (function_exists('random_bytes')) {
        return random_bytes($length);
    }
    $strong = false;
    $bytes = function_exists('openssl_random_pseudo_bytes')
        ? openssl_random_pseudo_bytes($length, $strong) : false;
    if ($strong && $bytes !== false && strlen($bytes) === $length) {
        return $bytes;
    }

    // The package contains a randomly generated installation key for older PHP.
    static $counter = 0;
    $key = require __DIR__ . '/instance_key.php';
    $nonce = session_id() . ':' . uniqid('', true) . ':' . (++$counter);
    return substr(hash_hmac('sha256', $nonce, $key, true), 0, $length);
}

function secureEquals($expected, $actual)
{
    if (function_exists('hash_equals')) {
        return hash_equals($expected, $actual);
    }
    $length = strlen($expected);
    if ($length !== strlen($actual)) {
        return false;
    }
    $difference = 0;
    for ($i = 0; $i < $length; $i++) {
        $difference |= ord($expected[$i]) ^ ord($actual[$i]);
    }
    return $difference === 0;
}

function makePasswordHash($password)
{
    if (function_exists('password_hash')) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
    } else {
        $salt = strtr(substr(base64_encode(secureBytes(16)), 0, 22),
            'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/',
            './ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789');
        $hash = crypt($password, '$2y$12$' . $salt);
    }
    return is_string($hash) && strlen($hash) === 60 ? $hash : false;
}

function verifyPassword($password, $hash)
{
    if (strlen($password) > 72 || strpos($password, "\0") !== false) {
        return false;
    }
    if (function_exists('password_verify')) {
        return password_verify($password, $hash);
    }
    return strlen($hash) === 60 && substr($hash, 0, 4) === '$2y$'
        && secureEquals($hash, crypt($password, $hash));
}
