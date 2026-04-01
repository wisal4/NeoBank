<?php
// virement_process.php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
$u = $_SESSION['user'];

$compte_dest_num  = trim($_POST['compte_dest'] ?? '');
$montant          = floatval($_POST['montant'] ?? 0);
$description      = trim($_POST['description'] ?? 'Virement');
$type             = $_POST['type'] ?? 'virement';

// Validations
if ($montant <= 0) {
    $_SESSION['error'] = "Le montant doit être supérieur à 0.";
    header("Location: virement.php"); exit;
}

// Vérifier solde
$stmt = $pdo->prepare("SELECT solde FROM comptes WHERE id = ?");
$stmt->execute([$u['compte_id']]);
$solde = $stmt->fetchColumn();

if ($montant > $solde) {
    $_SESSION['error'] = "Solde insuffisant. Votre solde est de " . number_format($solde,2,',',' ') . " MAD.";
    header("Location: virement.php"); exit;
}

// Trouver compte destinataire
$compte_dest_num = preg_replace('/\s/', '', $compte_dest_num);
$stmt2 = $pdo->prepare("SELECT id FROM comptes WHERE REPLACE(numero_compte,' ','') = ?");
$stmt2->execute([$compte_dest_num]);
$dest = $stmt2->fetch();

if (!$dest) {
    $_SESSION['error'] = "Compte bénéficiaire introuvable. Vérifiez le numéro.";
    header("Location: virement.php"); exit;
}

if ($dest['id'] == $u['compte_id']) {
    $_SESSION['error'] = "Vous ne pouvez pas faire un virement vers votre propre compte.";
    header("Location: virement.php"); exit;
}

// Effectuer le virement en transaction SQL
try {
    $pdo->beginTransaction();

    // Débiter source
    $pdo->prepare("UPDATE comptes SET solde = solde - ? WHERE id = ?")->execute([$montant, $u['compte_id']]);

    // Créditer destination
    $pdo->prepare("UPDATE comptes SET solde = solde + ? WHERE id = ?")->execute([$montant, $dest['id']]);

    // Enregistrer transaction
    $pdo->prepare("INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES (?,?,?,?,?)")
        ->execute([$u['compte_id'], $dest['id'], $montant, $type, $description]);

    $pdo->commit();

    // Mettre à jour la session
    $_SESSION['user']['solde'] = $solde - $montant;
    $_SESSION['success'] = "Virement de " . number_format($montant,2,',',' ') . " MAD effectué avec succès !";

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = "Erreur lors du virement. Veuillez réessayer.";
}

header("Location: virement.php");
exit;
