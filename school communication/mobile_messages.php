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
       LIST MESSAGES
    ========================== */

    if ($action === "list") {

        $search = trim($data["search"] ?? "");
        $channel = trim($data["channel"] ?? "");
        $status = trim($data["status"] ?? "");

        $sql = "
            SELECT
                m.message_id,
                m.campaign_id,
                m.contact_id,
                m.channel,
                m.recipient_address,
                m.subject,
                m.body,
                m.queued_at,
                m.sent_at,
                m.status,
                m.cost,
                m.created_at,
                m.updated_at,
                c.full_name AS contact_name,
                cp.campaign_name
            FROM messages m
            LEFT JOIN contacts c
                ON m.contact_id = c.contact_id
            LEFT JOIN campaigns cp
                ON m.campaign_id = cp.campaign_id
            WHERE 1=1
        ";

        $params = [];

        if ($search !== "") {

            $sql .= "
                AND (
                    m.recipient_address LIKE ?
                    OR m.subject LIKE ?
                    OR m.body LIKE ?
                    OR c.full_name LIKE ?
                    OR cp.campaign_name LIKE ?
                )
            ";

            $searchValue = "%" . $search . "%";

            $params[] = $searchValue;
            $params[] = $searchValue;
            $params[] = $searchValue;
            $params[] = $searchValue;
            $params[] = $searchValue;
        }

        if ($channel !== "") {
            $sql .= " AND m.channel = ?";
            $params[] = $channel;
        }

        if ($status !== "") {
            $sql .= " AND m.status = ?";
            $params[] = $status;
        }

        $sql .= "
            ORDER BY m.message_id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $messages = $stmt->fetchAll();

        /* Contacts for message form */

        $contactStmt = $pdo->query("
            SELECT
                contact_id,
                full_name,
                phone,
                email,
                preferred_channel,
                is_subscribed
            FROM contacts
            ORDER BY full_name ASC
        ");

        $contacts = $contactStmt->fetchAll();

        /* Campaigns for message form */

        $campaignStmt = $pdo->query("
            SELECT
                campaign_id,
                campaign_name
            FROM campaigns
            ORDER BY campaign_id DESC
        ");

        $campaigns = $campaignStmt->fetchAll();

        $total = count($messages);
        $sms = 0;
        $email = 0;
        $sent = 0;
        $delivered = 0;
        $queued = 0;

        foreach ($messages as $message) {

            if ($message["channel"] === "SMS") {
                $sms++;
            }

            if ($message["channel"] === "Email") {
                $email++;
            }

            if ($message["status"] === "Sent") {
                $sent++;
            }

            if ($message["status"] === "Delivered") {
                $delivered++;
            }

            if ($message["status"] === "Queued") {
                $queued++;
            }
        }

        echo json_encode([
            "success" => true,
            "messages" => $messages,
            "contacts" => $contacts,
            "campaigns" => $campaigns,
            "counts" => [
                "total" => $total,
                "sms" => $sms,
                "email" => $email,
                "sent" => $sent,
                "delivered" => $delivered,
                "queued" => $queued
            ]
        ]);

        exit;
    }


    /* =========================
       ADD MESSAGE
    ========================== */

    if ($action === "add") {

        $campaignId = !empty($data["campaign_id"])
            ? (int)$data["campaign_id"]
            : null;

        $contactId = !empty($data["contact_id"])
            ? (int)$data["contact_id"]
            : null;

        $channel = trim($data["channel"] ?? "");
        $recipientAddress =
            trim($data["recipient_address"] ?? "");

        $subject = trim($data["subject"] ?? "");
        $body = trim($data["body"] ?? "");

        $status = trim($data["status"] ?? "Queued");

        $costValue = $data["cost"] ?? null;

        $cost = ($costValue === "" || $costValue === null)
            ? null
            : (float)$costValue;

        if (
            $channel === "" ||
            $recipientAddress === "" ||
            $body === ""
        ) {

            echo json_encode([
                "success" => false,
                "message" =>
                    "Please enter the channel, recipient and message."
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
                "message" => "Invalid message channel."
            ]);

            exit;
        }

        $allowedStatuses = [
            "Queued",
            "Sent",
            "Delivered"
        ];

        if (!in_array($status, $allowedStatuses, true)) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid message status."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO messages
            (
                campaign_id,
                contact_id,
                channel,
                recipient_address,
                subject,
                body,
                status,
                cost
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $campaignId,
            $contactId,
            $channel,
            $recipientAddress,
            $subject !== "" ? $subject : null,
            $body,
            $status,
            $cost
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Message added successfully.",
            "message_id" => $pdo->lastInsertId()
        ]);

        exit;
    }


    /* =========================
       UPDATE MESSAGE
    ========================== */

    if ($action === "update") {

        $messageId =
            (int)($data["message_id"] ?? 0);

        $campaignId = !empty($data["campaign_id"])
            ? (int)$data["campaign_id"]
            : null;

        $contactId = !empty($data["contact_id"])
            ? (int)$data["contact_id"]
            : null;

        $channel = trim($data["channel"] ?? "");
        $recipientAddress =
            trim($data["recipient_address"] ?? "");

        $subject = trim($data["subject"] ?? "");
        $body = trim($data["body"] ?? "");
        $status = trim($data["status"] ?? "Queued");

        $costValue = $data["cost"] ?? null;

        $cost = ($costValue === "" || $costValue === null)
            ? null
            : (float)$costValue;

        if ($messageId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid message ID."
            ]);

            exit;
        }

        if (
            $channel === "" ||
            $recipientAddress === "" ||
            $body === ""
        ) {

            echo json_encode([
                "success" => false,
                "message" =>
                    "Please enter the channel, recipient and message."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE messages
            SET
                campaign_id = ?,
                contact_id = ?,
                channel = ?,
                recipient_address = ?,
                subject = ?,
                body = ?,
                status = ?,
                cost = ?
            WHERE message_id = ?
        ");

        $stmt->execute([
            $campaignId,
            $contactId,
            $channel,
            $recipientAddress,
            $subject !== "" ? $subject : null,
            $body,
            $status,
            $cost,
            $messageId
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Message updated successfully."
        ]);

        exit;
    }


    /* =========================
       DELETE MESSAGE
    ========================== */

    if ($action === "delete") {

        $messageId =
            (int)($data["message_id"] ?? 0);

        if ($messageId <= 0) {

            echo json_encode([
                "success" => false,
                "message" => "Invalid message ID."
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            DELETE FROM messages
            WHERE message_id = ?
        ");

        $stmt->execute([
            $messageId
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Message deleted successfully."
        ]);

        exit;
    }


    echo json_encode([
        "success" => false,
        "message" => "Unknown action."
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to process message request."
    ]);
}
?>