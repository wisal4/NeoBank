<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$compte_id = intval($data['compte_id'] ?? 0);

if ($compte_id === 0) {
    echo json_encode(["success" => false, "message" => "compte_id requis"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT t.*,
        CASE WHEN t.compte_source = ? THEN 'debit' ELSE 'credit' END as sens
    FROM transactions t
    WHERE t.compte_source = ? OR t.compte_dest = ?
    ORDER BY t.date DESC
    LIMIT 50
");
$stmt->execute([$compte_id, $compte_id, $compte_id]);
$transactions = $stmt->fetchAll();

echo json_encode(["success" => true, "transactions" => $transactions]);