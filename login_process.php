<?php
session_start();
require 'config/database.php';

$login    = trim($_POST['login'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($login) || empty($password)) {
    header('Location: login.php?error=Champs+requis');
    exit;
}

$stmt = $pdo->prepare("SELECT u.*, c.id as compte_id, c.numero_compte, c.solde 
    FROM users u 
    LEFT JOIN comptes c ON c.user_id = u.id 
    WHERE u.email = ? OR u.telephone = ? 
    LIMIT 1");
$stmt->execute([$login, $login]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: login.php?error=Identifiants+incorrects');
    exit;
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id'            => $user['id'],
    'nom'           => $user['nom'],
    'prenom'        => $user['prenom'],
    'email'         => $user['email'] ?? '',
    'telephone'     => $user['telephone'] ?? '',
    'compte_id'     => $user['compte_id'],
    'numero_compte' => $user['numero_compte'],
    'solde'         => $user['solde'],
];

header('Location: dashboard.php');
exit;