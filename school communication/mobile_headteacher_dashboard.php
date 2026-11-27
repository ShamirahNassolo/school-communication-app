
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

    // Verify that this account belongs to an active Head Teacher.
    $userStmt = $pdo->prepare("
        SELECT user_id, username, full_name, role, is_active
        FROM users
        WHERE user_id = :user_id
        LIMIT 1
    ");

    $userStmt->execute([
        ":user_id" => $user_id
    ]);

    $user = $userStmt->fetch();

    if (!$user || !(int)$user["is_active"]) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "Account not found or inactive."
        ]);
        exit;
    }

    if (strcasecmp(trim($user["role"]), "Head Teacher") !== 0) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "Access denied. Head Teacher access only."
        ]);
        exit;
    }

    // Count records for the monitoring dashboard.
    function getHeadTeacherCount($pdo, $table)
    {
        $allowedTables = [
            "contacts",
            "classes",
            "announcements",
            "messages",
            "campaigns",
            "emergency_alerts"
        ];

        if (!in_array($table, $allowedTables, true)) {
            return 0;
        }

        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM `$table`"
        );

        return (int)$stmt->fetchColumn();
    }

    $totalContacts = getHeadTeacherCount($pdo, "contacts");
    $totalClasses = getHeadTeacherCount($pdo, "classes");
    $totalAnnouncements = getHeadTeacherCount($pdo, "announcements");
    $totalMessages = getHeadTeacherCount($pdo, "messages");
    $totalCampaigns = getHeadTeacherCount($pdo, "campaigns");
    $totalAlerts = getHeadTeacherCount($pdo, "emergency_alerts");

    echo json_encode([
        "success" => true,

        "user" => [
            "user_id" => (int)$user["user_id"],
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
            "alerts" => $totalAlerts
        ],

        "system_status" => "Online"
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load Head Teacher dashboard information."
    ]);
}

?>
