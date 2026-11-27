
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

try {
    require_once "database.php";

    $input = json_decode(file_get_contents("php://input"), true);
    $userId = isset($input["user_id"]) ? (int)$input["user_id"] : 0;

    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "A valid user ID is required. Please log in again."
        ]);
        exit;
    }

    $userQuery = $pdo->prepare("
        SELECT user_id, full_name, role, is_active
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ");
    $userQuery->execute([$userId]);
    $user = $userQuery->fetch(PDO::FETCH_ASSOC);

    if (!$user || (int)$user["is_active"] !== 1) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "This account is inactive or could not be found."
        ]);
        exit;
    }

    if ($user["role"] !== "Communication Officer") {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Communication Officer access is required."
        ]);
        exit;
    }

    $count = function ($sql) use ($pdo) {
        return (int)$pdo->query($sql)->fetchColumn();
    };

    /*
     * MESSAGE STATISTICS
     */
    $totalMessages = $count("
        SELECT COUNT(*) FROM messages
    ");

    $deliveredMessages = $count("
        SELECT COUNT(*) FROM messages
        WHERE status = 'Delivered'
    ");

    $queuedMessages = $count("
        SELECT COUNT(*) FROM messages
        WHERE status = 'Queued'
    ");

    $failedMessages = $count("
        SELECT COUNT(*) FROM messages
        WHERE status IN ('Failed', 'Rejected')
    ");

    /*
     * CAMPAIGN STATISTICS
     */
    $totalCampaigns = $count("
        SELECT COUNT(*) FROM campaigns
    ");

    $scheduledCampaigns = $count("
        SELECT COUNT(*) FROM campaigns
        WHERE status = 'Scheduled'
    ");

    /*
     * ANNOUNCEMENT STATISTICS
     */
    $totalAnnouncements = $count("
        SELECT COUNT(*) FROM announcements
    ");

    $activeAnnouncements = $count("
        SELECT COUNT(*) FROM announcements
        WHERE publish_date <= CURDATE()
        AND (expiry_date IS NULL OR expiry_date >= CURDATE())
    ");

    /*
     * EMERGENCY ALERT STATISTICS
     */
    $totalAlerts = $count("
        SELECT COUNT(*) FROM emergency_alerts
    ");

    $activeAlerts = $count("
        SELECT COUNT(*) FROM emergency_alerts
        WHERE is_resolved = 0
    ");

    /*
     * RECENT ANNOUNCEMENTS
     */
    $stmt = $pdo->query("
        SELECT
            announcement_id,
            title,
            audience,
            priority,
            publish_date,
            expiry_date
        FROM announcements
        ORDER BY announcement_id DESC
        LIMIT 6
    ");
    $recentAnnouncements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
     * RECENT MESSAGES
     */
    $stmt = $pdo->query("
        SELECT
            m.message_id,
            m.channel,
            m.recipient_address,
            m.status,
            m.queued_at,
            c.full_name
        FROM messages m
        LEFT JOIN contacts c
            ON m.contact_id = c.contact_id
        ORDER BY m.message_id DESC
        LIMIT 6
    ");
    $recentMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
     * RECENT CAMPAIGNS
     */
    $stmt = $pdo->query("
        SELECT
            campaign_id,
            campaign_name,
            channel,
            scheduled_time,
            status,
            total_recipients
        FROM campaigns
        ORDER BY campaign_id DESC
        LIMIT 6
    ");
    $recentCampaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
     * RECENT EMERGENCY ALERTS
     */
    $stmt = $pdo->query("
        SELECT
            alert_id,
            alert_type,
            message,
            issued_at,
            recipients_count,
            is_resolved
        FROM emergency_alerts
        ORDER BY alert_id DESC
        LIMIT 5
    ");
    $recentAlerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "message" => "Communication dashboard loaded successfully.",
        "user" => [
            "user_id" => (int)$user["user_id"],
            "full_name" => $user["full_name"],
            "role" => $user["role"]
        ],
        "stats" => [
            "activeAnnouncements" => $activeAnnouncements,
            "totalAnnouncements" => $totalAnnouncements,
            "totalMessages" => $totalMessages,
            "deliveredMessages" => $deliveredMessages,
            "queuedMessages" => $queuedMessages,
            "failedMessages" => $failedMessages,
            "totalCampaigns" => $totalCampaigns,
            "scheduledCampaigns" => $scheduledCampaigns,
            "totalAlerts" => $totalAlerts,
            "activeAlerts" => $activeAlerts
        ],
        "recentAnnouncements" => $recentAnnouncements,
        "recentMessages" => $recentMessages,
        "recentCampaigns" => $recentCampaigns,
        "recentAlerts" => $recentAlerts
    ]);

} catch (Throwable $e) {
    error_log("Communication dashboard error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "The dashboard could not load. Please check the database connection and table structure."
    ]);
}
?>
