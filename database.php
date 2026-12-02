
<?php

header("Content-Type: application/json");

// CHANGE: Database Name
$dbname = "customerrs_db";

$host = "localhost";
$username = "root";
$password = "";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch(PDOException $e) {
    http_response_code(500);
    die(json_encode(["status"=>"error","message"=>"Database connection failed"]));
}
