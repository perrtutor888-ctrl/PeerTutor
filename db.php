<?php
session_start();

$pdo = new PDO(
    "mysql:host=localhost;dbname=peertutor;charset=utf8mb4",
    "root",
    "",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function go($page, $message) {
    $_SESSION["message"] = $message;
    header("Location: " . $page);
    exit;
}

if (empty($_SESSION["token"])) {
    $_SESSION["token"] = bin2hex(random_bytes(32));
}

function checkToken() {
    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) {
        http_response_code(403);
        exit("Invalid request.");
    }
}
