<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);
$user_id = intval($data['user_id'] ?? 0);
$action  = $data['action'] ?? 'get';

if ($action === 'get') {
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, telephone, adresse, ville, photo, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    echo json_encode(["success" => true, "user" => $user]);

} elseif ($action === 'update') {
    $stmt = $pdo->prepare("UPDATE users SET nom=?, prenom=?, adresse=?, ville=?, telephone=? WHERE id=?");
    $stmt->execute([
        $data['nom'] ?? '',
        $data['prenom'] ?? '',
        $data['adresse'] ?? '',
        $data['ville'] ?? '',
        $data['telephone'] ?? '',
        $user_id
    ]);
    echo json_encode(["success" => true, "message" => "Profil mis à jour"]);

} elseif ($action === 'change_password') {
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!password_verify($data['old_password'] ?? '', $user['password'])) {
        echo json_encode(["success" => false, "message" => "Ancien mot de passe incorrect"]);
        exit;
    }

    $hash = password_hash($data['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
    echo json_encode(["success" => true, "message" => "Mot de passe modifié"]);
}
