<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$user_id   = intval($data['user_id'] ?? 0);
$compte_id = intval($data['compte_id'] ?? 0);
$type      = $data['type'] ?? '';
$reference = trim($data['reference'] ?? '');
$montant   = floatval($data['montant'] ?? 0);

if ($montant <= 0 || empty($reference)) {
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
    $pdo->prepare("INSERT INTO factures (user_id, type, reference, montant, statut) VALUES (?, ?, ?, ?, 'payee')")->execute([$user_id, $type, $reference, $montant]);
    $pdo->prepare("INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES (?, 0, ?, 'facture', ?)")->execute([$compte_id, $montant, "Paiement $type - $reference"]);

    $pdo->commit();
    echo json_encode([
        "success" => true,
        "message" => "Facture payée avec succès",
        "nouveau_solde" => $compte['solde'] - $montant
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => "Erreur paiement"]);
}