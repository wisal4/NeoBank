<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$user_id   = intval($data['user_id'] ?? 0);
$compte_id = intval($data['compte_id'] ?? 0);
$numero    = trim($data['numero'] ?? '');
$montant   = floatval($data['montant'] ?? 0);
$operateur = trim($data['operateur'] ?? '');

if ($montant <= 0 || empty($numero) || empty($operateur)) {
    echo json_encode(["success" => false, "message" => "Données invalides"]);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM comptes WHERE id = ? FOR UPDATE");
    $stmt->execute([$compte_id]);
    $compte = $stmt->fetch();

    if (!$compte || $compte['solde'] < $montant) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "Solde insuffisant"]);
        exit;
    }

    $pdo->prepare("UPDATE comptes SET solde = solde - ? WHERE id = ?")->execute([$montant, $compte_id]);
    $pdo->prepare("INSERT INTO recharges (user_id, compte_id, numero_telephone, montant, operateur) VALUES (?, ?, ?, ?, ?)")->execute([$user_id, $compte_id, $numero, $montant, $operateur]);
    $pdo->prepare("INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES (?, 0, ?, 'recharge', ?)")->execute([$compte_id, $montant, "Recharge $operateur - $numero"]);

    $pdo->commit();
    echo json_encode([
        "success" => true,
        "message" => "Recharge effectuée",
        "nouveau_solde" => $compte['solde'] - $montant
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => "Erreur recharge"]);
}