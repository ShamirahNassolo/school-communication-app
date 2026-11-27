<?php

header("Content-Type: application/json");

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

require_once "database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$user_id = intval($data["user_id"] ?? 0);

if ($user_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "User ID is required."
    ]);
    exit;
}

try {

    // Check logged-in user
    $userStmt = $pdo->prepare("
        SELECT
            user_id,
            username,
            full_name,
            role,
            is_active
        FROM users
        WHERE user_id = :user_id
        LIMIT 1
    ");

    $userStmt->execute([
        ":user_id" => $user_id
    ]);

    $user = $userStmt->fetch();

    if (!$user) {
        echo json_encode([
            "success" => false,
            "message" => "User account not found."
        ]);
        exit;
    }

    if (!$user["is_active"]) {
        echo json_encode([
            "success" => false,
            "message" => "This user account is inactive."
        ]);
        exit;
    }

    // Function for counting records
    function getCount($pdo, $table)
    {
        $allowedTables = [
            "contacts",
            "classes",
            "announcements",
            "messages",
            "campaigns",
            "users",
            "emergency_alerts"
        ];

        if (!in_array($table, $allowedTables)) {
            return 0;
        }

        $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");

        return (int) $stmt->fetchColumn();
    }

    // Get dashboard statistics
    $totalContacts = getCount($pdo, "contacts");
    $totalClasses = getCount($pdo, "classes");
    $totalAnnouncements = getCount($pdo, "announcements");
    $totalMessages = getCount($pdo, "messages");
    $totalCampaigns = getCount($pdo, "campaigns");
    $totalUsers = getCount($pdo, "users");
    $totalAlerts = getCount($pdo, "emergency_alerts");

    echo json_encode([
        "success" => true,

        "user" => [
            "user_id" => $user["user_id"],
            "username" => $user["username"],
            "full_name" => $user["full_name"],
            "role" => $user["role"]
        ],

        "stats" => [
            "contacts" => $totalContacts,
            "classes" => $totalClasses,
            "announcements" => $totalAnnouncements,
            "messages" => $totalMessages,
            "campaigns" => $totalCampaigns,
            "users" => $totalUsers,
            "alerts" => $totalAlerts
        ],

        "system_status" => "Online"
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to load dashboard information."
    ]);
}

?>