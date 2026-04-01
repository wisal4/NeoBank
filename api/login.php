<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require '../config/database.php';
require '../config/security.php';

$data = json_decode(file_get_contents("php://input"), true);

$login    = trim($data['login'] ?? '');
$password = trim($data['password'] ?? '');

if (empty($login) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Champs requis"]);
    exit;
}

// PDO préparé — protection injection SQL
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR telephone = ? LIMIT 1");
$stmt->execute([$login, $login]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(["success" => false, "message" => "Compte introuvable"]);
    exit;
}

// Bcrypt verification
if (!password_verify($password, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Mot de passe incorrect"]);
    exit;
}

// Compte bancaire
$stmt2 = $pdo->prepare("SELECT * FROM comptes WHERE user_id = ? LIMIT 1");
$stmt2->execute([$user['id']]);
$compte = $stmt2->fetch();

// Générer JWT
$token = generateJWT($user['id']);

echo json_encode([
    "success" => true,
    "token"   => $token,
    "user"    => [
        "id"            => $user['id'],
        "nom"           => $user['nom'],
        "prenom"        => $user['prenom'],
        "email"         => $user['email'] ?? '',
        "telephone"     => $user['telephone'] ?? '',
        "adresse"       => $user['adresse'] ?? '',
        "photo"         => $user['photo'] ?? '',
        "compte_id"     => $compte['id'] ?? 0,
        "numero_compte" => $compte['numero_compte'] ?? 'N/A',
        "solde"         => $compte['solde'] ?? 0,
    ]
]);