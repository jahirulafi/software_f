
<?php

header("Content-Type: application/json");
include_once "../config/database.php";

// ========== CHANGE ONLY HERE ==========

// CHANGE 1: Table Name
$table = "customers";

// CHANGE 2: Primary Key
$primaryKey = "customer_id";

// CHANGE 3: Column Names (except ID)
$fields = ["customer_name", "number", "product_1", "product_2"];

// ======================================

$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$data = json_decode(file_get_contents("php://input"), true);

try {

    // GET: Read All / Single
    if ($method == "GET") {

        if ($id !== null && (!ctype_digit((string)$id) || $id < 1)) {
            http_response_code(400);
            exit(json_encode(["message"=>"Invalid ID"]));
        }

        if ($id !== null) {
            $stmt = $conn->prepare("SELECT * FROM $table WHERE $primaryKey=?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$result) {
                http_response_code(404);
                echo json_encode(["message"=>"Record not found"]);
            } else {
                http_response_code(200);
                echo json_encode($result);
            }

        } else {
            $stmt = $conn->query("SELECT * FROM $table");
            http_response_code(200);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
    }

    // POST: Insert
    elseif ($method == "POST") {

        if (!is_array($data) || empty($data)) {
            http_response_code(400);
            exit(json_encode(["message"=>"Invalid JSON body"]));
        }

        foreach ($fields as $field) {
            if (!isset($data[$field]) || $data[$field] === "") {
                http_response_code(400);
                exit(json_encode(["message"=>"$field is required"]));
            }
        }

        $columns = implode(",", $fields);
        $marks = implode(",", array_fill(0, count($fields), "?"));

        $stmt = $conn->prepare("INSERT INTO $table ($columns) VALUES ($marks)");
        $stmt->execute(array_map(fn($f) => $data[$f], $fields));

        http_response_code(201);
        echo json_encode(["message"=>"Record added", "id"=>$conn->lastInsertId()]);
    }

    // PUT: Update All Fields (ID in Body)
    elseif ($method == "PUT") {

        if (!is_array($data) || !isset($data[$primaryKey]) ||
            !ctype_digit((string)$data[$primaryKey]) || $data[$primaryKey] < 1) {
            http_response_code(400);
            exit(json_encode(["message"=>"Valid ID is required"]));
        }

        foreach ($fields as $field) {
            if (!isset($data[$field]) || $data[$field] === "") {
                http_response_code(400);
                exit(json_encode(["message"=>"$field is required"]));
            }
        }

        $check = $conn->prepare("SELECT * FROM $table WHERE $primaryKey=?");
        $check->execute([$data[$primaryKey]]);

        if (!$check->fetch()) {
            http_response_code(404);
            exit(json_encode(["message"=>"Record not found"]));
        }

        $set = implode("=?,", $fields) . "=?";
        $values = array_map(fn($f) => $data[$f], $fields);
        $values[] = $data[$primaryKey];

        $stmt = $conn->prepare("UPDATE $table SET $set WHERE $primaryKey=?");
        $stmt->execute($values);

        http_response_code(200);
        echo json_encode(["message"=>"Record updated"]);
    }

    // PATCH: Update Selected Fields (ID in URL)
    elseif ($method == "PATCH") {

        if ($id === null || !ctype_digit((string)$id) || $id < 1 ||
            !is_array($data) || empty($data)) {
            http_response_code(400);
            exit(json_encode(["message"=>"Invalid ID or empty body"]));
        }

        foreach ($data as $field => $value) {
            if (!in_array($field, $fields, true) || $value === "" || $value === null) {
                http_response_code(400);
                exit(json_encode(["message"=>"Invalid field or value"]));
            }
        }

        $check = $conn->prepare("SELECT * FROM $table WHERE $primaryKey=?");
        $check->execute([$id]);

        if (!$check->fetch()) {
            http_response_code(404);
            exit(json_encode(["message"=>"Record not found"]));
        }

        $set = implode("=?,", array_keys($data)) . "=?";
        $values = array_values($data);
        $values[] = $id;

        $stmt = $conn->prepare("UPDATE $table SET $set WHERE $primaryKey=?");
        $stmt->execute($values);

        http_response_code(200);
        echo json_encode(["message"=>"Record updated"]);
    }

    // DELETE: Delete Record
    elseif ($method == "DELETE") {

        if ($id === null || !ctype_digit((string)$id) || $id < 1) {
            http_response_code(400);
            exit(json_encode(["message"=>"Invalid ID"]));
        }

        $stmt = $conn->prepare("DELETE FROM $table WHERE $primaryKey=?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() == 0) {
            http_response_code(404);
            echo json_encode(["message"=>"Record not found"]);
        } else {
            http_response_code(200);
            echo json_encode(["message"=>"Record deleted"]);
        }
    }

    // Negative Test: Invalid Method
    else {
        http_response_code(405);
        echo json_encode(["message"=>"Method not allowed"]);
    }

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["message"=>"Database error"]);
}
?>
