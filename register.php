<?php
session_start();
require 'config/database.php';

$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = trim($_POST['nom'] ?? '');
    $prenom   = trim($_POST['prenom'] ?? '');
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$nom || !$prenom || !$login || !$password) {
        $error = "Veuillez remplir tous les champs.";
    } elseif ($password !== $confirm) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit faire au moins 6 caractères.";
    } else {
        // Détecter email ou téléphone
        $email     = null;
        $telephone = null;
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $email = $login;
        } else {
            $telephone = $login;
        }

        // Vérifier si compte existe déjà
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR telephone = ?");
        $check->execute([$login, $login]);
        if ($check->fetch()) {
            $error = "Ce compte existe déjà.";
        } else {
            try {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $pdo->prepare("INSERT INTO users (nom, prenom, email, telephone, password) VALUES (?,?,?,?,?)")
                    ->execute([$nom, $prenom, $email, $telephone, $hash]);
                $userId = $pdo->lastInsertId();

                // Créer compte bancaire
                $numCompte = 'MA' . str_pad($userId, 12, '0', STR_PAD_LEFT) . rand(100, 999);
                $pdo->prepare("INSERT INTO comptes (user_id, numero_compte, solde, type_compte) VALUES (?,?,?,?)")
                    ->execute([$userId, $numCompte, 5000.00, 'courant']);
                $compteId = $pdo->lastInsertId();

                // Créer carte bancaire automatiquement
                $numeroCarte = implode(' ', [
                    rand(1000,9999), rand(1000,9999),
                    rand(1000,9999), rand(1000,9999)
                ]);
                $expiration = date('m/Y', strtotime('+3 years'));
                $cvv  = rand(100, 999);
                $type = rand(0,1) ? 'visa' : 'mastercard';
                $pdo->prepare("INSERT INTO cartes (user_id, compte_id, numero_carte, type_carte, date_expiration, cvv) VALUES (?,?,?,?,?,?)")
                    ->execute([$userId, $compteId, $numeroCarte, $type, $expiration, $cvv]);

                $pdo->commit();
                $_SESSION['success_register'] = "Compte créé avec succès ! Connectez-vous.";
                header("Location: login.php");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Erreur lors de la création du compte : " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Banking — Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--gold:#C9A84C;--gold-light:#E8C97A;--dark:#0A0E1A;--dark-2:#111827;--dark-3:#1E2636;--text:#F0EDE8;--text-muted:#8A8FA0;--red:#E05C5C}
        body{font-family:'DM Sans',sans-serif;background:var(--dark);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px}
        .register-box{background:var(--dark-2);border:1px solid rgba(255,255,255,0.07);border-radius:20px;padding:40px;width:100%;max-width:480px}
        .logo{display:flex;align-items:center;gap:10px;margin-bottom:32px;justify-content:center}
        .logo-icon{width:38px;height:38px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}
        .logo-text{font-family:'Playfair Display',serif;font-size:20px}
        h2{font-family:'Playfair Display',serif;font-size:24px;margin-bottom:6px;text-align:center}
        .subtitle{color:var(--text-muted);font-size:13px;text-align:center;margin-bottom:32px}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .form-group{margin-bottom:18px}
        label{display:block;font-size:11px;font-weight:500;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px}
        input{width:100%;background:var(--dark-3);border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:13px 16px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;transition:all 0.3s;outline:none}
        input:focus{border-color:var(--gold);background:rgba(201,168,76,0.05);box-shadow:0 0 0 3px rgba(201,168,76,0.1)}
        input::placeholder{color:var(--text-muted)}
        .btn{width:100%;padding:15px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border:none;border-radius:10px;color:var(--dark);font-family:'DM Sans',sans-serif;font-size:15px;font-weight:600;cursor:pointer;margin-top:8px;transition:all 0.3s}
        .btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,168,76,0.35)}
        .error{background:rgba(224,92,92,0.12);border:1px solid rgba(224,92,92,0.3);border-radius:8px;padding:12px 16px;font-size:13px;color:var(--red);margin-bottom:20px}
        .login-link{text-align:center;font-size:13px;color:var(--text-muted);margin-top:24px}
        .login-link a{color:var(--gold);text-decoration:none;font-weight:500}
    </style>
</head>
<body>
<div class="register-box">
    <div class="logo"><div class="logo-icon">🏦</div><span class="logo-text">NeoBank</span></div>
    <h2>Créer un compte</h2>
    <p class="subtitle">Rejoignez NeoBank et gérez vos finances en toute simplicité</p>

    <?php if ($error): ?>
        <div class="error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" placeholder="nom" required>
            </div>
            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" placeholder="prenom" required>
            </div>
        </div>
        <div class="form-group">
            <label>Email ou numéro de téléphone</label>
<input type="text" name="login" placeholder="email.com ou numéro de téléphone" required autofocus>
        </div>
        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="password" placeholder="Min. 6 caractères" required>
        </div>
        <div class="form-group">
            <label>Confirmer le mot de passe</label>
            <input type="password" name="confirm" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn">Créer mon compte</button>
    </form>

    <div class="login-link">Déjà un compte ? <a href="login.php">Se connecter</a></div>
</div>
</body>
</html>
