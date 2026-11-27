<?php

header("Content-Type: application/json");

// Allow requests from the mobile app
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight request
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

require_once "database.php";


// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}


// Get JSON data sent by React Native
$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data["username"] ?? "");
$password = $data["password"] ?? "";


// Check required fields
if ($username === "" || $password === "") {

    echo json_encode([
        "success" => false,
        "message" => "Please enter both your username and password."
    ]);

    exit;
}


try {

    // Find the user
    $sql = "SELECT
                user_id,
                username,
                password_hash,
                full_name,
                role,
                linked_id,
                is_active
            FROM users
            WHERE username = :username
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":username" => $username
    ]);

    $user = $stmt->fetch();


    // User does not exist
    if (!$user) {

        echo json_encode([
            "success" => false,
            "message" => "Incorrect username or password."
        ]);

        exit;
    }


    // Check if account is active
    if (!$user["is_active"]) {

        echo json_encode([
            "success" => false,
            "message" => "Your account is inactive. Please contact the administrator."
        ]);

        exit;
    }


    // Verify password
    if (!password_verify($password, $user["password_hash"])) {

        echo json_encode([
            "success" => false,
            "message" => "Incorrect username or password."
        ]);

        exit;
    }


    // Update last login
    $update = $pdo->prepare("
        UPDATE users
        SET last_login = CURRENT_TIMESTAMP
        WHERE user_id = :user_id
    ");

    $update->execute([
        ":user_id" => $user["user_id"]
    ]);


    // Successful login
    echo json_encode([
        "success" => true,
        "message" => "Login successful.",
        "user" => [
            "user_id" => $user["user_id"],
            "username" => $user["username"],
            "full_name" => $user["full_name"],
            "role" => $user["role"],
            "linked_id" => $user["linked_id"]
        ]
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong while connecting to the system."
    ]);

}

?>