<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
$u = $_SESSION['user'];

$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Solde à jour
$stmt = $pdo->prepare("SELECT solde FROM comptes WHERE id = ?");
$stmt->execute([$u['compte_id']]);
$solde = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Banking — Virement</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --gold: #C9A84C; --gold-light: #E8C97A;
            --dark: #0f172a; --dark-2: #1e293b; --dark-3: #273044; --dark-4: #252D40;
            --text: #f1f5f9; --text-muted: #94a3b8;
            --green: #4CAF82; --red: #E05C5C;
            --sidebar-w: 260px;
        }
        body { font-family: 'DM Sans', sans-serif; background: var(--dark); color: var(--text); min-height: 100vh; display: flex; }

        .sidebar { width: var(--sidebar-w); background: var(--dark-2); border-right: 1px solid rgba(255,255,255,0.06); display: flex; flex-direction: column; padding: 30px 20px; position: fixed; height: 100vh; }
        .logo { display: flex; align-items: center; gap: 10px; padding: 10px 12px; margin-bottom: 40px; }
        .logo-icon { width: 36px; height: 36px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 17px; }
        .logo-text { font-family: 'Playfair Display', serif; font-size: 18px; }
        nav { flex: 1; }
        .nav-label { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-muted); padding: 0 12px; margin-bottom: 10px; margin-top: 28px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 10px; text-decoration: none; color: var(--text-muted); font-size: 14px; transition: all 0.2s; margin-bottom: 4px; }
        .nav-item:hover, .nav-item.active { background: var(--dark-3); color: var(--text); }
        .nav-item.active { color: var(--gold); }
        .nav-icon { font-size: 17px; width: 20px; text-align: center; }
        .sidebar-footer { border-top: 1px solid rgba(255,255,255,0.06); padding-top: 20px; }
        .user-card { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 10px; }
        .avatar { width: 38px; height: 38px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; color: var(--dark); font-size: 14px; flex-shrink: 0; }
        .user-name { font-size: 13px; font-weight: 500; }
        .user-role { font-size: 11px; color: var(--text-muted); }

        .main { margin-left: var(--sidebar-w); flex: 1; padding: 40px; max-width: 800px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 28px; margin-bottom: 8px; }
        .page-sub { color: var(--text-muted); font-size: 14px; margin-bottom: 40px; }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; }
        .alert-success { background: rgba(76,175,130,0.12); border: 1px solid rgba(76,175,130,0.3); color: var(--green); }
        .alert-error   { background: rgba(224,92,92,0.12);  border: 1px solid rgba(224,92,92,0.3);  color: var(--red); }

        .solde-banner {
            background: var(--dark-2);
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 14px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 32px;
        }
        .solde-label { font-size: 12px; letter-spacing: 1px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 6px; }
        .solde-val { font-family: 'Playfair Display', serif; font-size: 28px; color: var(--gold); }

        .form-card { background: var(--dark-2); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 32px; }
        .form-title { font-size: 16px; font-weight: 500; margin-bottom: 28px; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 11px; font-weight: 500; letter-spacing: 1.5px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 10px; }
        input, select, textarea {
            width: 100%; background: var(--dark-3); border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px; padding: 14px 18px; color: var(--text);
            font-family: 'DM Sans', sans-serif; font-size: 15px; transition: all 0.3s; outline: none;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--gold); background: rgba(201,168,76,0.05);
            box-shadow: 0 0 0 3px rgba(201,168,76,0.1);
        }
        select option { background: var(--dark-3); }
        input::placeholder, textarea::placeholder { color: var(--text-muted); }

        .amount-wrapper { position: relative; }
        .amount-currency {
            position: absolute; right: 16px; top: 50%; transform: translateY(-50%);
            color: var(--gold); font-weight: 500; font-size: 14px;
        }
        .amount-wrapper input { padding-right: 60px; }

        .btn-submit {
            width: 100%; padding: 16px; background: linear-gradient(135deg, var(--gold), var(--gold-light));
            border: none; border-radius: 10px; color: var(--dark);
            font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 600;
            cursor: pointer; margin-top: 12px; transition: all 0.3s;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(201,168,76,0.35); }

        .info-box { background: var(--dark-3); border-radius: 10px; padding: 16px; margin-top: 20px; display: flex; gap: 10px; align-items: flex-start; }
        .info-icon { font-size: 18px; flex-shrink: 0; }
        .info-text { font-size: 13px; color: var(--text-muted); line-height: 1.6; }
    </style>
</head>
<body>
    

<aside class="sidebar">
    <div class="logo"> <span class="logo-icon">🏦</span><span class="logo-text">NeoBank</span></div>
   <nav>
    <div class="nav-label">Menu principal</div>
    <a href="dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Tableau de bord</a>
    <a href="virement.php" class="nav-item active"><span class="nav-icon">↗️</span> Virement</a>
    <a href="historique.php" class="nav-item"><span class="nav-icon">📋</span> Historique</a>
    <a href="carte.php" class="nav-item"><span class="nav-icon">💳</span> Ma Carte</a>
    <a href="factures.php" class="nav-item"><span class="nav-icon">📄</span> Factures</a>
    <a href="recharge.php" class="nav-item"><span class="nav-icon">📱</span> Recharge</a>
    <a href="profil.php" class="nav-item"><span class="nav-icon">👤</span> Mon profil</a>
     <div class="nav-label">Paramètres</div>
    <a href="logout.php" class="nav-item"><span class="nav-icon">🚪</span> Déconnexion</a>
</nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="avatar"><?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div>
                <div class="user-role">Client particulier</div>
            </div>
        </div>
    </div>
</aside>

<main class="main">
    <h1 class="page-title">Effectuer un virement</h1>
    <p class="page-sub">Transférez de l'argent vers un autre compte bancaire</p>

    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="solde-banner">
        <div>
            <div class="solde-label">Solde disponible</div>
            <div class="solde-val"><?= number_format($solde, 2, ',', ' ') ?> MAD</div>
        </div>
        <div style="font-size:32px; opacity:0.4">💳</div>
    </div>

    <div class="form-card">
        <div class="form-title">Détails du virement</div>
        <form method="POST" action="virement_process.php">
            <div class="form-group">
                <label>Numéro de compte bénéficiaire</label>
                <input type="text" name="compte_dest" placeholder="ex: MA00 1234 5678" required>
            </div>

            <div class="form-row">
                <div class="form-group" style="margin-bottom:0">
                    <label>Nom du bénéficiaire</label>
                    <input type="text" name="nom_beneficiaire" placeholder="Nom Prénom" required>
                </div>
                <div class="form-group" style="margin-bottom:0">
                    <label>Montant</label>
                    <div class="amount-wrapper">
                        <input type="number" name="montant" step="0.01" min="1" max="<?= $solde ?>" placeholder="0.00" required>
                        <span class="amount-currency">MAD</span>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top:20px">
                <label>Motif du virement</label>
                <input type="text" name="description" placeholder="ex: Loyer Janvier, Remboursement...">
            </div>

            <div class="form-group">
                <label>Type de virement</label>
                <select name="type">
                    <option value="virement">Virement standard (1-2 jours)</option>
                    <option value="virement_immediat">Virement immédiat</option>
                </select>
            </div>

            <button type="submit" class="btn-submit">Confirmer le virement →</button>
        </form>

        <div class="info-box">
            <span class="info-icon">ℹ️</span>
            <div class="info-text">
                Les virements standards sont traités sous 1 à 2 jours ouvrés.
                Le montant sera débité immédiatement de votre compte.
                Vérifiez les coordonnées du bénéficiaire avant de confirmer.
            </div>
        </div>
    </div>
</main>

</body>
</html>
