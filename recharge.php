<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
require 'config/lang.php';
$u = $_SESSION['user'];

$message = ''; $isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operateur = $_POST['operateur'];
    $numero    = trim($_POST['numero']);
    $montant   = floatval($_POST['montant']);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT * FROM comptes WHERE id = ? FOR UPDATE");
        $stmt->execute([$u['compte_id']]);
        $compte = $stmt->fetch();

        if ($compte['solde'] < $montant) {
            $pdo->rollBack();
            $message = 'Solde insuffisant';
        } else {
            $pdo->prepare("UPDATE comptes SET solde = solde - ? WHERE id = ?")->execute([$montant, $u['compte_id']]);
            $pdo->prepare("INSERT INTO recharges (user_id, compte_id, numero_telephone, montant, operateur) VALUES (?, ?, ?, ?, ?)")->execute([$u['id'], $u['compte_id'], $numero, $montant, $operateur]);
            $pdo->prepare("INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES (?, 0, ?, 'recharge', ?)")->execute([$u['compte_id'], $montant, "Recharge $operateur - $numero"]);
            $pdo->commit();
            $message = "Recharge effectuée avec succès !";
            $isSuccess = true;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur : " . $e->getMessage();
    }
}

$stmt = $pdo->prepare("SELECT solde FROM comptes WHERE id = ?");
$stmt->execute([$u['compte_id']]);
$solde = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recharge Mobile — NeoBank</title>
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
.main { margin-left:var(--sidebar-w); flex:1; padding:40px; max-width:800px; }
.page-title { font-family:'Playfair Display',serif; font-size:28px; margin-bottom:8px; }
.page-title span { color:var(--gold-light); }
.page-sub { color:var(--text-muted); font-size:14px; margin-bottom:32px; }
.solde-box { background:var(--dark-2); border:1px solid rgba(201,168,76,0.3); border-radius:16px; padding:22px 26px; margin-bottom:28px; display:flex; align-items:center; justify-content:space-between; }
.solde-label { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:6px; }
.solde-val { font-size:30px; font-weight:800; color:var(--gold-light); }
.alert { padding:14px 18px; border-radius:12px; margin-bottom:24px; font-size:14px; display:flex; align-items:center; gap:10px; }
.alert-success { background:rgba(76,175,130,0.1); border:1px solid rgba(76,175,130,0.3); color:var(--green); }
.alert-error { background:rgba(224,92,92,0.1); border:1px solid rgba(224,92,92,0.3); color:var(--red); }
.section-label { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:14px; }
.form-card { background:var(--dark-2); border:1px solid rgba(255,255,255,0.06); border-radius:16px; padding:28px; margin-bottom:20px; }
.ops-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:24px; }
.op-btn { padding:18px 10px; background:var(--dark-3); border:1.5px solid rgba(255,255,255,0.08); border-radius:14px; text-align:center; cursor:pointer; transition:all 0.2s; font-size:14px; font-weight:600; color:var(--text-muted); }
.op-btn:hover,.op-btn.active { border-color:var(--gold); color:var(--gold-light); background:rgba(201,168,76,0.08); }
.montants-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-bottom:24px; }
.montant-btn { padding:14px; background:var(--dark-3); border:1.5px solid rgba(255,255,255,0.08); border-radius:12px; text-align:center; cursor:pointer; font-size:14px; font-weight:600; color:var(--text-muted); transition:all 0.2s; }
.montant-btn:hover,.montant-btn.active { border-color:var(--gold); color:var(--gold-light); background:rgba(201,168,76,0.08); }
.form-group { margin-bottom:20px; }
.form-group label { font-size:11px; color:var(--text-muted); display:block; margin-bottom:8px; text-transform:uppercase; letter-spacing:1px; }
.form-group input { width:100%; background:var(--dark-3); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:14px 16px; color:var(--text); font-size:14px; font-family:'DM Sans',sans-serif; outline:none; transition:border 0.2s; }
.form-group input:focus { border-color:var(--gold); }
.btn-submit { width:100%; padding:16px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border:none; border-radius:12px; color:var(--dark); font-size:15px; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:all 0.2s; }
.btn-submit:hover { opacity:0.9; transform:translateY(-1px); }
@media(max-width:900px) { .sidebar{display:none;} .main{margin-left:0;padding:20px;} .ops-grid{grid-template-columns:repeat(2,1fr);} }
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
        <a href="recharge.php" class="nav-item active"><span class="nav-icon">📱</span> <?= $t['recharge'] ?></a>
        <a href="profil.php" class="nav-item"><span class="nav-icon">👤</span> <?= $t['profil'] ?></a>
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
    <h1 class="page-title">Recharge Mobile</h1>
    <p class="page-sub">Rechargez votre téléphone en quelques secondes</p>

    <div class="solde-box">
        <div>
            <div class="solde-label">Solde disponible</div>
            <div class="solde-val"><?= number_format($solde, 2, ',', ' ') ?> MAD</div>
        </div>
        <span style="font-size:32px;"></span>
    </div>

    <?php if ($message): ?>
    <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-error' ?>">
        <?= $isSuccess ? '✅' : '❌' ?> <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="rechargeForm">
        <div class="form-card">
            <div class="section-label">Opérateur</div>
            <div class="ops-grid">
                <div class="op-btn active" onclick="selectOp(this,'Maroc Telecom')">📡 Maroc Telecom</div>
                <div class="op-btn" onclick="selectOp(this,'Orange')">🟠 Orange</div>
                <div class="op-btn" onclick="selectOp(this,'Inwi')">🔵 Inwi</div>
            </div>
            <input type="hidden" name="operateur" id="operateur" value="Maroc Telecom">

            <div class="form-group">
                <label>Numéro de téléphone</label>
                <input type="tel" name="numero" placeholder="06XXXXXXXX" required>
            </div>

            <div class="section-label">Montant (MAD)</div>
            <div class="montants-grid">
                <?php foreach ([10,20,30,50,100,200] as $m): ?>
                <div class="montant-btn <?= $m===10?'active':'' ?>"
                    onclick="selectMontant(this,<?= $m ?>)">
                    <?= $m ?> MAD
                </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="montant" id="montant" value="10">

            <button type="submit" class="btn-submit" id="submitBtn">
                 Recharger 10 MAD
            </button>
        </div>
    </form>
</main>

<script>
function selectOp(el, op) {
    document.querySelectorAll('.op-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('operateur').value = op;
}
function selectMontant(el, m) {
    document.querySelectorAll('.montant-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('montant').value = m;
    document.getElementById('submitBtn').textContent = '📱 Recharger ' + m + ' MAD';
}
</script>
</body>
</html>