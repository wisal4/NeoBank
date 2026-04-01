<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$compte_source = intval($data['compte_source'] ?? 0);
$compte_dest   = trim($data['compte_dest'] ?? '');
$montant       = floatval($data['montant'] ?? 0);
$description   = trim($data['description'] ?? 'Virement');

if ($montant <= 0) {
    echo json_encode(["success" => false, "message" => "Montant invalide"]);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM comptes WHERE id = ? FOR UPDATE");
    $stmt->execute([$compte_source]);
    $source = $stmt->fetch();

    if (!$source || $source['solde'] < $montant) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "Solde insuffisant"]);
        exit;
    }

    $stmt2 = $pdo->prepare("SELECT * FROM comptes WHERE numero_compte = ? FOR UPDATE");
    $stmt2->execute([$compte_dest]);
    $dest = $stmt2->fetch();

    if (!$dest) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "Compte destinataire introuvable"]);
        exit;
    }

    $pdo->prepare("UPDATE comptes SET solde = solde - ? WHERE id = ?")->execute([$montant, $compte_source]);
    $pdo->prepare("UPDATE comptes SET solde = solde + ? WHERE id = ?")->execute([$montant, $dest['id']]);
    $pdo->prepare("INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES (?, ?, ?, 'virement', ?)")
        ->execute([$compte_source, $dest['id'], $montant, $description]);

    $pdo->commit();
    echo json_encode([
        "success" => true,
        "message" => "Virement effectué",
        "nouveau_solde" => $source['solde'] - $montant
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => "Erreur lors du virement"]);
}