
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Use POST to access this endpoint."
    ]);
    exit;
}

require_once "database.php";

try {
    $input = json_decode(file_get_contents("php://input"), true);
    $userId = $input["user_id"] ?? null;

    if (!$userId || !is_numeric($userId)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "A valid user ID is required."
        ]);
        exit;
    }

    // Confirm that the account is active and has the Bursar role.
    $stmt = $pdo->prepare("
        SELECT user_id, username, full_name, role, is_active
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || (int)$user["is_active"] !== 1) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "This account is missing or inactive."
        ]);
        exit;
    }

    if ($user["role"] !== "Bursar") {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Bursar access is required."
        ]);
        exit;
    }

    // SMS credit and financial statistics.
    $stmt = $pdo->query("
        SELECT
            COALESCE(SUM(units_purchased), 0) AS totalCreditsPurchased,
            COALESCE(SUM(units_remaining), 0) AS totalCreditsRemaining,
            COALESCE(SUM(amount_paid), 0) AS totalSmsCost
        FROM sms_credits
    ");
    $credits = $stmt->fetch(PDO::FETCH_ASSOC);

    // Message statistics.
    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS totalMessages,
            COALESCE(SUM(status = 'Delivered'), 0) AS deliveredMessages,
            COALESCE(SUM(status = 'Failed'), 0) AS failedMessages,
            COALESCE(SUM(status = 'Queued'), 0) AS queuedMessages
        FROM messages
    ");
    $messages = $stmt->fetch(PDO::FETCH_ASSOC);

    // Campaign statistics.
    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS totalCampaigns,
            COALESCE(SUM(status = 'Scheduled'), 0) AS scheduledCampaigns
        FROM campaigns
    ");
    $campaigns = $stmt->fetch(PDO::FETCH_ASSOC);

    // Recent SMS credit purchases.
    $stmt = $pdo->query("
        SELECT
            credit_id,
            provider,
            units_purchased,
            amount_paid,
            purchase_date,
            units_remaining
        FROM sms_credits
        ORDER BY purchase_date DESC
        LIMIT 6
    ");
    $recentCredits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent communication records.
    $stmt = $pdo->query("
        SELECT
            message_id,
            channel,
            recipient_address,
            status,
            cost,
            sent_at
        FROM messages
        ORDER BY message_id DESC
        LIMIT 8
    ");
    $recentMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "user" => [
            "user_id" => $user["user_id"],
            "username" => $user["username"],
            "full_name" => $user["full_name"],
            "role" => $user["role"]
        ],
        "stats" => [
            "totalCreditsPurchased" => (float)$credits["totalCreditsPurchased"],
            "totalCreditsRemaining" => (float)$credits["totalCreditsRemaining"],
            "totalSmsCost" => (float)$credits["totalSmsCost"],
            "totalMessages" => (int)$messages["totalMessages"],
            "deliveredMessages" => (int)$messages["deliveredMessages"],
            "failedMessages" => (int)$messages["failedMessages"],
            "queuedMessages" => (int)$messages["queuedMessages"],
            "totalCampaigns" => (int)$campaigns["totalCampaigns"],
            "scheduledCampaigns" => (int)$campaigns["scheduledCampaigns"]
        ],
        "recentCredits" => $recentCredits,
        "recentMessages" => $recentMessages
    ], JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {
    error_log("Bursar dashboard API error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "The Bursar dashboard could not load. Check the database connection and table structure."
    ]);
}
?>
