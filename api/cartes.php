<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? 'list';

if ($action === 'list') {
    $user_id = intval($data['user_id'] ?? 0);

    if ($user_id === 0) {
        echo json_encode(["success" => false, "message" => "user_id requis"]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT ca.*, c.numero_compte, c.solde, c.type_compte
        FROM cartes ca
        JOIN comptes c ON c.id = ca.compte_id
        WHERE ca.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cartes = $stmt->fetchAll();

    foreach ($cartes as &$carte) {
        $carte['iban'] = 'MA64 ' . chunk_split(
            str_pad($user_id * 7 + 1000000, 20, '0', STR_PAD_LEFT), 4, ' ');
        $carte['bic'] = 'NEOBBKMA';
        $carte['rib'] = '007 ' . str_pad($user_id, 8, '0', STR_PAD_LEFT)
                      . ' ' . $carte['numero_compte'];
    }

    echo json_encode(["success" => true, "cartes" => $cartes]);

} elseif ($action === 'toggle') {
    $stmt = $pdo->prepare("UPDATE cartes SET statut = ? WHERE id = ?");
    $stmt->execute([$data['statut'], $data['carte_id']]);
    echo json_encode(["success" => true, "message" => "Carte mise à jour"]);
}
