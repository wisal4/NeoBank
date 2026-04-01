<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$nom      = trim($data['nom'] ?? '');
$prenom   = trim($data['prenom'] ?? '');
$login    = trim($data['login'] ?? '');
$password = trim($data['password'] ?? '');

if (empty($nom) || empty($prenom) || empty($login) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Tous les champs sont requis"]);
    exit;
}

$email = null; $telephone = null;
if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
    $email = $login;
} else {
    $telephone = $login;
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR telephone = ?");
$stmt->execute([$login, $login]);
if ($stmt->fetch()) {
    echo json_encode(["success" => false, "message" => "Ce compte existe déjà"]);
    exit;
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, telephone, password) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$nom, $prenom, $email, $telephone, $hash]);
$userId = $pdo->lastInsertId();

$numero = 'MA' . str_pad($userId, 12, '0', STR_PAD_LEFT) . rand(100, 999);
$stmt = $pdo->prepare("INSERT INTO comptes (user_id, numero_compte, solde) VALUES (?, ?, ?)");
$stmt->execute([$userId, $numero, 5000]);
$compteId = $pdo->lastInsertId();

// Créer carte automatiquement
$numeroCarte = implode(' ', [
    rand(1000,9999), rand(1000,9999),
    rand(1000,9999), rand(1000,9999)
]);
$expiration = date('m/Y', strtotime('+3 years'));
$cvv = rand(100, 999);
$type = rand(0,1) ? 'visa' : 'mastercard';

$stmt = $pdo->prepare("INSERT INTO cartes (user_id, compte_id, numero_carte, type_carte, date_expiration, cvv) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([$userId, $compteId, $numeroCarte, $type, $expiration, $cvv]);

echo json_encode(["success" => true, "message" => "Compte créé avec succès"]);