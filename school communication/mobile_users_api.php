
<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

session_start();
require_once "database.php";

function respond($success, $message, $extra = []) {
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    respond(false, "POST requests only.");
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    respond(false, "Invalid JSON data.");
}

$userId = filter_var(
    $data["user_id"] ?? null,
    FILTER_VALIDATE_INT
);

$action = $data["action"] ?? "";

if (!$userId || !in_array($action, ["list", "add", "toggle", "delete"], true)) {
    http_response_code(400);
    respond(false, "Invalid user ID or action.");
}

try {
    /*
     * Confirm the requesting account exists and is an Administrator.
     * This check alone is NOT sufficient for production mobile security;
     * see the security note below.
     */
    $check = $pdo->prepare(
        "SELECT user_id, role, is_active
         FROM users
         WHERE user_id = ?
         LIMIT 1"
    );
    $check->execute([$userId]);
    $admin = $check->fetch(PDO::FETCH_ASSOC);

    if (
        !$admin ||
        $admin["role"] !== "Administrator" ||
        !in_array($admin["is_active"], [1, "1", true], true)
    ) {
        http_response_code(403);
        respond(false, "Administrator access required.");
    }

    // LIST USERS
    if ($action === "list") {
        $stmt = $pdo->query(
            "SELECT user_id, full_name, username, role,
                    is_active, last_login, created_at
             FROM users
             ORDER BY created_at DESC"
        );

        respond(true, "Users loaded successfully.", [
            "users" => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    // ADD USER
    if ($action === "add") {
        $fullName = trim($data["full_name"] ?? "");
        $username = trim($data["username"] ?? "");
        $password = $data["password"] ?? "";
        $newRole = $data["new_role"] ?? "";

        $allowedRoles = [
            "Administrator",
            "Head Teacher",
            "Communication Officer",
            "Bursar",
            "Class Teacher"
        ];

        if (
            $fullName === "" ||
            $username === "" ||
            strlen($password) < 8 ||
            !in_array($newRole, $allowedRoles, true)
        ) {
            http_response_code(400);
            respond(
                false,
                "Enter all details, choose a valid role, and use a password of at least 8 characters."
            );
        }

        $duplicate = $pdo->prepare(
            "SELECT user_id FROM users WHERE username = ? LIMIT 1"
        );
        $duplicate->execute([$username]);

        if ($duplicate->fetch()) {
            http_response_code(409);
            respond(false, "That username already exists.");
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insert = $pdo->prepare(
            "INSERT INTO users
             (username, password_hash, full_name, role, is_active)
             VALUES (?, ?, ?, ?, 1)"
        );

        $insert->execute([
            $username,
            $passwordHash,
            $fullName,
            $newRole
        ]);

        respond(true, "User account created successfully.");
    }

    // ACTIVATE OR DEACTIVATE USER
    if ($action === "toggle") {
        $targetId = filter_var(
            $data["target_user_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$targetId) {
            http_response_code(400);
            respond(false, "Invalid account selected.");
        }

        if ($targetId === (int)$userId) {
            http_response_code(400);
            respond(false, "You cannot deactivate your own account here.");
        }

        $targetStmt = $pdo->prepare(
            "SELECT user_id, is_active FROM users WHERE user_id = ?"
        );
        $targetStmt->execute([$targetId]);
        $target = $targetStmt->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            http_response_code(404);
            respond(false, "User account not found.");
        }

        $newStatus = (int)$target["is_active"] === 1 ? 0 : 1;

        $update = $pdo->prepare(
            "UPDATE users SET is_active = ? WHERE user_id = ?"
        );
        $update->execute([$newStatus, $targetId]);

        respond(
            true,
            $newStatus === 1
                ? "User account activated."
                : "User account deactivated."
        );
    }

    // DELETE USER
    if ($action === "delete") {
        $targetId = filter_var(
            $data["target_user_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$targetId) {
            http_response_code(400);
            respond(false, "Invalid account selected.");
        }

        if ($targetId === (int)$userId) {
            http_response_code(400);
            respond(false, "You cannot delete your own account.");
        }

        $delete = $pdo->prepare(
            "DELETE FROM users WHERE user_id = ?"
        );
        $delete->execute([$targetId]);

        if ($delete->rowCount() === 0) {
            http_response_code(404);
            respond(false, "User account not found.");
        }

        respond(true, "User account deleted successfully.");
    }

} catch (PDOException $e) {
    http_response_code(500);
    respond(false, "A database error occurred. Check the PHP error log.");
}
