<?php

header("Content-Type: application/json");

require_once "database.php";

$response = [
    "success" => true,
    "message" => "SCNS API connected successfully to the database.",
    "database" => "school_communication_db"
];

echo json_encode($response);

?>