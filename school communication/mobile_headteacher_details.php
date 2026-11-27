
<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "POST requests only."
    ]);
    exit;
}

require_once "database.php";

try {
    $input = json_decode(file_get_contents("php://input"), true);

    $userId = (int)($input["user_id"] ?? 0);
    $section = strtolower(trim($input["section"] ?? ""));

    if ($userId <= 0) {
        throw new Exception("A valid user ID is required.");
    }

    // Confirm that this is an active Head Teacher account.
    $stmt = $pdo->prepare("
        SELECT user_id, full_name, role, is_active
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        (int)$user["is_active"] !== 1 ||
        strcasecmp($user["role"], "Head Teacher") !== 0
    ) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Head Teacher access required."
        ]);
        exit;
    }

    // Only these read-only sections are permitted.
    switch ($section) {
        case "announcements":
            $title = "Recent Announcements";

            $sql = "
                SELECT announcement_id, title, body, audience,
                       priority, publish_date, expiry_date
                FROM announcements
                ORDER BY publish_date DESC, announcement_id DESC
                LIMIT 50
            ";
            break;

        case "communication":
        case "messages":
            $section = "communication";
            $title = "Recent Communication";

            $sql = "
                SELECT m.message_id, m.channel, m.status, m.queued_at,
                       c.full_name
                FROM messages m
                LEFT JOIN contacts c
                    ON m.contact_id = c.contact_id
                ORDER BY m.message_id DESC
                LIMIT 50
            ";
            break;

        case "classes":
            $title = "School Classes";

            $sql = "
                SELECT class_id, class_name, stream, school_level,
                       class_teacher, capacity
                FROM classes
                ORDER BY
                    CASE school_level
                        WHEN 'Nursery' THEN 1
                        WHEN 'Primary' THEN 2
                        WHEN 'Secondary' THEN 3
                        ELSE 4
                    END,
                    class_id
                LIMIT 200
            ";
            break;

        case "contacts":
            $title = "Contact Overview";

            $sql = "
                SELECT contact_type, COUNT(*) AS total
                FROM contacts
                GROUP BY contact_type
                ORDER BY total DESC
            ";
            break;

        case "alerts":
        case "emergency-alerts":
            $section = "alerts";
            $title = "Emergency Alerts";

            // Return the existing alert columns without assuming
            // column names that may differ in your database.
            $sql = "SELECT * FROM emergency_alerts LIMIT 50";
            break;

        default:
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Unknown monitoring section."
            ]);
            exit;
    }

    $stmt = $pdo->query($sql);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "title" => $title,
        "section" => $section,
        "records" => $records
    ]);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not load the requested school records."
    ]);
}
