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
$action = $data["action"] ?? "list";

try {

    /* =========================
       LIST CAMPAIGNS
    ========================== */

    if ($action === "list") {

        $search = trim($data["search"] ?? "");
        $channel = trim($data["channel"] ?? "");
        $status = trim($data["status"] ?? "");

        $sql = "
            SELECT
                c.campaign_id,
                c.campaign_name,
                c.template_id,
                c.group_id,
                c.channel,
                c.scheduled_time,
                c.status,
                c.total_recipients,
                c.created_by,
                c.created_at,
                c.updated_at,
                u.full_name AS created_by_name
            FROM campaigns c
            LEFT JOIN users u
                ON c.created_by = u.user_id
            WHERE 1=1
        ";

        $params = [];

        if ($search !== "") {

            $sql .= "
                AND (
                    c.campaign_name LIKE ?
                    OR c.status LIKE ?
                )
            ";

            $searchValue = "%" . $search . "%";

            $params[] = $searchValue;
            $params[] = $searchValue;
        }

        if ($channel !== "") {
            $sql .= " AND c.channel = ?";
            $params[] = $channel;
        }

        if ($status !== "") {
            $sql .= " AND c.status = ?";
            $params[] = $status;
        }

        $sql .= "
            ORDER BY c.campaign_id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $campaigns = $stmt->fetchAll();

        $total = count($campaigns);
        $scheduled = 0;
        $sent = 0;
        $draft = 0;
        $cancelled = 0;
        $sms = 0;
        $email = 0;

        foreach ($campaigns as $campaign) {

            switch ($campaign["status"]) {

                case "Scheduled":
                    $scheduled++;
                    break;

                case "Sent":
                    $sent++;
                    break;

                case "Draft":
                    $draft++;
                    break;

                case "Cancelled":
                    $cancelled++;
                    break;
            }

            if ($campaign["channel"] === "SMS") {
                $sms++;
            }

            if ($campaign["channel"] === "Email") {
                $email++;
            }
        }

        echo json_encode([
            "success" => true,
            "campaigns" => $campaigns,
            "counts" => [
                "total" => $total,
                "scheduled" => $scheduled,
                "sent" => $sent,
                "draft" => $draft,
                "cancelled" => $cancelled,
                "sms" => $sms,
                "email" => $email
            ]
        ]);

        exit;
    }


    /* =========================
       ADD CAMPAIGN
    ========================== */

    if ($action === "add") {

        $campaignName =
            trim($data["campaign_name"] ?? "");

        $templateId = !empty($data["template_id"])
            ? (int)$data["template_id"]
            : null;

        $groupId = !empty($data["group_id"])
            ? (int)$data["group_id"]
            : null;

        $channel =
            trim($data["channel"] ?? "");

        $scheduledTime =
            trim($data["scheduled_time"] ?? "");

        $status =
            trim($data["status"] ?? "Draft");

        $totalRecipients =
            isset($data["total_recipients"])
                ? (int)$data["total_recipients"]
                : 0;

        $createdBy =
            (int)($data["created_by"] ?? 0);

        if (
            $campaignName === "" ||
            $channel === "" ||
            $scheduledTime === ""
        ) {

            echo json_encode([
                "success" => false,
                "message" =>
                    "Please enter the campaign name, channel and scheduled time."
            ]);

            exit;
        }

        $allowedChannels = [
            "SMS",
            "Email"
        ];

        if (!in_array($channel, $allowedChannels, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid campaign channel."
            ]);

            exit;
        }

        $allowedStatuses = [
            "Draft",
            "Scheduled",
            "Sent",
            "Cancelled"
        ];

        if (!in_array($status, $allowedStatuses, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid campaign status."
            ]);

            exit;
        }

        if ($totalRecipients < 0) {
            $totalRecipients = 0;
        }

        if ($createdBy <= 0) {

            echo json_encode([
                "success" => false,
                "message" =>
                    "A valid user account is required to create a campaign."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO campaigns
            (
                campaign_name,
                template_id,
                group_id,
                channel,
                scheduled_time,
                status,
                total_recipients,
                created_by
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $campaignName,
            $templateId,
            $groupId,
            $channel,
            $scheduledTime,
            $status,
            $totalRecipients,
            $createdBy
        ]);

        echo json_encode([
            "success" => true,
            "message" =>
                "Campaign created successfully.",
            "campaign_id" =>
                $pdo->lastInsertId()
        ]);

        exit;
    }


    /* =========================
       UPDATE CAMPAIGN
    ========================== */

    if ($action === "update") {

        $campaignId =
            (int)($data["campaign_id"] ?? 0);

        $campaignName =
            trim($data["campaign_name"] ?? "");

        $templateId = !empty($data["template_id"])
            ? (int)$data["template_id"]
            : null;

        $groupId = !empty($data["group_id"])
            ? (int)$data["group_id"]
            : null;

        $channel =
            trim($data["channel"] ?? "");

        $scheduledTime =
            trim($data["scheduled_time"] ?? "");

        $status =
            trim($data["status"] ?? "Draft");

        $totalRecipients =
            isset($data["total_recipients"])
                ? (int)$data["total_recipients"]
                : 0;

        if ($campaignId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid campaign ID."
            ]);

            exit;
        }

        if (
            $campaignName === "" ||
            $channel === "" ||
            $scheduledTime === ""
        ) {

            echo json_encode([
                "success" => false,
                "message" =>
                    "Please enter the campaign name, channel and scheduled time."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE campaigns
            SET
                campaign_name = ?,
                template_id = ?,
                group_id = ?,
                channel = ?,
                scheduled_time = ?,
                status = ?,
                total_recipients = ?
            WHERE campaign_id = ?
        ");

        $stmt->execute([
            $campaignName,
            $templateId,
            $groupId,
            $channel,
            $scheduledTime,
            $status,
            $totalRecipients,
            $campaignId
        ]);

        echo json_encode([
            "success" => true,
            "message" =>
                "Campaign updated successfully."
        ]);

        exit;
    }


    /* =========================
       DELETE CAMPAIGN
    ========================== */

    if ($action === "delete") {

        $campaignId =
            (int)($data["campaign_id"] ?? 0);

        if ($campaignId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid campaign ID."
            ]);

            exit;
        }

        try {

            $stmt = $pdo->prepare("
                DELETE FROM campaigns
                WHERE campaign_id = ?
            ");

            $stmt->execute([
                $campaignId
            ]);

            echo json_encode([
                "success" => true,
                "message" =>
                    "Campaign deleted successfully."
            ]);

        } catch (PDOException $e) {

            echo json_encode([
                "success" => false,
                "message" =>
                    "This campaign cannot be deleted because messages may already be linked to it."
            ]);
        }

        exit;
    }


    echo json_encode([
        "success" => false,
        "message" => "Unknown action."
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Unable to process campaign request."
    ]);
}
?>