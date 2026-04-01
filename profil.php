<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
require 'config/lang.php';
$u = $_SESSION['user'];
$user_id = $u['id'];

$message = ''; $isSuccess = false;

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'update_profil') {
        $stmt = $pdo->prepare("UPDATE users SET nom=?, prenom=?, telephone=?, adresse=?, ville=? WHERE id=?");
        $stmt->execute([$_POST['nom'], $_POST['prenom'], $_POST['telephone'], $_POST['adresse'], $_POST['ville'], $user_id]);
        $_SESSION['user']['nom']    = $_POST['nom'];
        $_SESSION['user']['prenom'] = $_POST['prenom'];
        $message = 'Profil mis à jour avec succès !';
        $isSuccess = true;
        $user = array_merge($user, $_POST);
    } elseif ($_POST['action'] === 'change_password') {
        if (!password_verify($_POST['old_password'], $user['password'])) {
            $message = 'Ancien mot de passe incorrect';
        } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
            $message = 'Les mots de passe ne correspondent pas';
        } else {
            $hash = password_hash($_POST['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $user_id]);
            $message = 'Mot de passe modifié avec succès !';
            $isSuccess = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon Profil — NeoBank</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
:root {
    --gold:#C9A84C; --gold-light:#E8C97A;
    --dark:#0f172a; --dark-2:#1e293b;
    --dark-3:#273044; --dark-4:#252D40;
    --text:#F1f5f9; --text-muted:#94a3b8;
    --green:#4CAF82; --red:#E05C5C;
    --sidebar-w:260px;
}
body { font-family:'DM Sans',sans-serif; background:var(--dark); color:var(--text); min-height:100vh; display:flex; }
.sidebar { width:var(--sidebar-w); background:var(--dark-2); border-right:1px solid rgba(255,255,255,0.06); display:flex; flex-direction:column; padding:30px 20px; position:fixed; height:100vh; overflow-y:auto; }
.logo { display:flex; align-items:center; gap:10px; padding:10px 12px; margin-bottom:40px; }
.logo-icon { width:36px; height:36px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:17px; }
.logo-text { font-family:'Playfair Display',serif; font-size:18px; }
.nav-label { font-size:10px; letter-spacing:2px; text-transform:uppercase; color:var(--text-muted); padding:0 12px; margin-bottom:10px; margin-top:28px; }
.nav-item { display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:10px; text-decoration:none; color:var(--text-muted); font-size:14px; transition:all 0.2s; margin-bottom:4px; }
.nav-item:hover,.nav-item.active { background:var(--dark-3); color:var(--text); }
.nav-item.active { color:var(--gold); }
.nav-icon { font-size:17px; width:20px; text-align:center; }
.sidebar-footer { border-top:1px solid rgba(255,255,255,0.06); padding-top:20px; margin-top:auto; }
.user-card { display:flex; align-items:center; gap:12px; padding:10px 12px; border-radius:10px; }
.avatar { width:38px; height:38px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:600; color:var(--dark); font-size:14px; flex-shrink:0; }
.user-name { font-size:13px; font-weight:500; }
.user-role { font-size:11px; color:var(--text-muted); }
.lang-box { padding:12px; margin-top:8px; }
.lang-label { font-size:10px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
.lang-btns { display:flex; gap:6px; }
.lang-btn { flex:1; text-align:center; padding:6px 4px; border-radius:7px; text-decoration:none; font-size:11px; font-weight:600; color:var(--text-muted); border:1px solid transparent; transition:all 0.2s; }
.lang-btn:hover { color:var(--gold); }
.lang-btn.active { background:rgba(201,168,76,0.15); color:var(--gold); border-color:rgba(201,168,76,0.4); }
.main { margin-left:var(--sidebar-w); flex:1; padding:40px; max-width:860px; }
.page-title { font-family:'Playfair Display',serif; font-size:28px; margin-bottom:8px; }
.page-title span { color:var(--gold-light); }
.page-sub { color:var(--text-muted); font-size:14px; margin-bottom:32px; }

/* AVATAR PROFIL */
.profil-header { background:var(--dark-2); border:1px solid rgba(255,255,255,0.06); border-radius:16px; padding:28px; margin-bottom:24px; display:flex; align-items:center; gap:20px; }
.avatar-big { width:72px; height:72px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:700; color:var(--dark); flex-shrink:0; }
.profil-info h2 { font-size:20px; font-weight:600; margin-bottom:4px; }
.profil-info p { font-size:13px; color:var(--text-muted); }
.badge-client { display:inline-flex; align-items:center; gap:5px; padding:4px 12px; background:rgba(201,168,76,0.12); border:1px solid rgba(201,168,76,0.3); border-radius:20px; font-size:12px; color:var(--gold); margin-top:8px; }

/* ALERT */
.alert { padding:14px 18px; border-radius:12px; margin-bottom:24px; font-size:14px; display:flex; align-items:center; gap:10px; }
.alert-success { background:rgba(76,175,130,0.1); border:1px solid rgba(76,175,130,0.3); color:var(--green); }
.alert-error { background:rgba(224,92,92,0.1); border:1px solid rgba(224,92,92,0.3); color:var(--red); }

/* FORM CARDS */
.section-card { background:var(--dark-2); border:1px solid rgba(255,255,255,0.06); border-radius:16px; padding:28px; margin-bottom:24px; }
.section-title { font-family:'Playfair Display',serif; font-size:18px; margin-bottom:24px; color:var(--gold-light); display:flex; align-items:center; gap:10px; }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.form-group { display:flex; flex-direction:column; gap:8px; }
.form-group.full { grid-column:span 2; }
.form-group label { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; }
.form-group input { background:var(--dark-3); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:13px 16px; color:var(--text); font-size:14px; font-family:'DM Sans',sans-serif; outline:none; transition:border 0.2s; }
.form-group input:focus { border-color:var(--gold); }
.form-group input:disabled { opacity:0.4; cursor:not-allowed; }
.btn-gold { padding:13px 28px; border-radius:10px; border:none; font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; font-family:'DM Sans',sans-serif; background:linear-gradient(135deg,var(--gold),var(--gold-light)); color:var(--dark); margin-top:8px; }
.btn-gold:hover { opacity:0.9; transform:translateY(-1px); }
.btn-outline { padding:13px 28px; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; font-family:'DM Sans',sans-serif; background:transparent; color:var(--gold); border:1.5px solid var(--gold); margin-top:8px; }
.btn-outline:hover { background:rgba(201,168,76,0.1); }
@media(max-width:900px) { .sidebar{display:none;} .main{margin-left:0;padding:20px;} .form-grid{grid-template-columns:1fr;} .form-group.full{grid-column:span 1;} }
</style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">
        <div class="logo-icon">🏦</div>
        <span class="logo-text">NeoBank</span>
    </div>
    <nav>
        <div class="nav-label">Menu principal</div>
        <a href="dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> <?= $t['dashboard'] ?></a>
        <a href="virement.php" class="nav-item"><span class="nav-icon">↗️</span> <?= $t['virement'] ?></a>
        <a href="historique.php" class="nav-item"><span class="nav-icon">📋</span> <?= $t['historique'] ?></a>
        <a href="carte.php" class="nav-item"><span class="nav-icon">💳</span> <?= $t['ma_carte'] ?></a>
        <a href="factures.php" class="nav-item"><span class="nav-icon">📄</span> <?= $t['factures'] ?></a>
        <a href="recharge.php" class="nav-item"><span class="nav-icon">📱</span> <?= $t['recharge'] ?></a>
        <a href="profil.php" class="nav-item active"><span class="nav-icon">👤</span> <?= $t['profil'] ?></a>
        <div class="nav-label">Compte</div>
        <a href="logout.php" class="nav-item"><span class="nav-icon">🚪</span> <?= $t['deconnexion'] ?></a>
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
    <h1 class="page-title">Mon Profil</h1>
    <p class="page-sub">Gérez vos informations personnelles et votre sécurité</p>

    <!-- HEADER PROFIL -->
    <div class="profil-header">
        <div class="avatar-big">
            <?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?>
        </div>
        <div class="profil-info">
            <h2><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></h2>
            <p><?= htmlspecialchars($user['email'] ?? $user['telephone'] ?? '') ?></p>
            <span class="badge-client">⭐ Client particulier</span>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-error' ?>">
        <?= $isSuccess ? '✅' : '❌' ?> <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- INFOS PERSONNELLES -->
    <div class="section-card">
        <div class="section-title">👤 Informations personnelles</div>
        <form method="POST">
            <input type="hidden" name="action" value="update_profil">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom"
                        value="<?= htmlspecialchars($user['nom']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom"
                        value="<?= htmlspecialchars($user['prenom']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email"
                        value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                        disabled>
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone"
                        value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Adresse</label>
                    <input type="text" name="adresse"
                        value="<?= htmlspecialchars($user['adresse'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Ville</label>
                    <input type="text" name="ville"
                        value="<?= htmlspecialchars($user['ville'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn-gold"> Mettre à jour</button>
        </form>
    </div>

    <!-- MOT DE PASSE -->
    <div class="section-card">
        <div class="section-title"> Changer le mot de passe</div>
        <form method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="form-grid">
                <div class="form-group full">
                    <label>Ancien mot de passe</label>
                    <input type="password" name="old_password" required>
                </div>
                <div class="form-group">
                    <label>Nouveau mot de passe</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirmer</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>
            <button type="submit" class="btn-outline"> Changer le mot de passe</button>
        </form>
    </div>
</main>
</body>
</html>
