<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
require 'config/lang.php';
$u = $_SESSION['user'];

$message = ''; $isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type      = $_POST['type'];
    $reference = trim($_POST['reference']);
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
            $pdo->prepare("INSERT INTO factures (user_id, type, reference, montant, statut) VALUES (?, ?, ?, ?, 'payee')")->execute([$u['id'], $type, $reference, $montant]);
            $pdo->prepare("INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES (?, 0, ?, 'facture', ?)")->execute([$u['compte_id'], $montant, "Paiement $type - $reference"]);
            $pdo->commit();
            $message = "Facture payée avec succès !";
            $isSuccess = true;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur lors du paiement : " . $e->getMessage();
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
<title>Paiement Factures — NeoBank</title>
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

/* SIDEBAR */
.sidebar { width:var(--sidebar-w); background:var(--dark-2); border-right:1px solid rgba(255,255,255,0.06); display:flex; flex-direction:column; padding:30px 20px; position:fixed; height:100vh; overflow-y:auto; }
.logo { display:flex; align-items:center; gap:10px; padding:10px 12px; margin-bottom:40px; }
.logo-icon { width:36px; height:36px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:17px; }
.logo-text { font-family:'Playfair Display',serif; font-size:18px; }
.nav-label { font-size:10px; letter-spacing:2px; text-transform:uppercase; color:var(--text-muted); padding:0 12px; margin-bottom:10px; margin-top:28px; }
.nav-item { display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:10px; text-decoration:none; color:var(--text-muted); font-size:14px; transition:all 0.2s; margin-bottom:4px; }
.nav-item:hover, .nav-item.active { background:var(--dark-3); color:var(--text); }
.nav-item.active { color:var(--gold); }
.nav-icon { font-size:17px; width:20px; text-align:center; }
.sidebar-footer { border-top:1px solid rgba(255,255,255,0.06); padding-top:20px; margin-top:auto; }
.user-card { display:flex; align-items:center; gap:12px; padding:10px 12px; border-radius:10px; }
.avatar { width:38px; height:38px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:600; color:var(--dark); font-size:14px; flex-shrink:0; }
.user-name { font-size:13px; font-weight:500; }
.user-role { font-size:11px; color:var(--text-muted); }

/* LANG */
.lang-box { padding:12px; margin-top:8px; }
.lang-label { font-size:10px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
.lang-btns { display:flex; gap:6px; }
.lang-btn { flex:1; text-align:center; padding:6px 4px; border-radius:7px; text-decoration:none; font-size:11px; font-weight:600; color:var(--text-muted); border:1px solid transparent; transition:all 0.2s; }
.lang-btn:hover { color:var(--gold); }
.lang-btn.active { background:rgba(201,168,76,0.15); color:var(--gold); border-color:rgba(201,168,76,0.4); }

/* MAIN */
.main { margin-left:var(--sidebar-w); flex:1; padding:40px; max-width:800px; }
.page-title { font-family:'Playfair Display',serif; font-size:28px; margin-bottom:8px; }
.page-title span { color:var(--gold-light); }
.page-sub { color:var(--text-muted); font-size:14px; margin-bottom:32px; }

/* SOLDE */
.solde-box { background:var(--dark-2); border:1px solid rgba(201,168,76,0.3); border-radius:16px; padding:22px 26px; margin-bottom:28px; display:flex; align-items:center; justify-content:space-between; }
.solde-label { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:6px; }
.solde-val { font-size:30px; font-weight:800; color:var(--gold-light); }

/* ALERT */
.alert { padding:14px 18px; border-radius:12px; margin-bottom:24px; font-size:14px; display:flex; align-items:center; gap:10px; }
.alert-success { background:rgba(76,175,130,0.1); border:1px solid rgba(76,175,130,0.3); color:var(--green); }
.alert-error { background:rgba(224,92,92,0.1); border:1px solid rgba(224,92,92,0.3); color:var(--red); }

/* TYPES */
.section-label { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; margin-bottom:14px; }
.types-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:28px; }
.type-btn { padding:20px 10px; background:var(--dark-2); border:1.5px solid rgba(255,255,255,0.08); border-radius:14px; text-align:center; cursor:pointer; transition:all 0.2s; }
.type-btn:hover { border-color:var(--gold); background:rgba(201,168,76,0.05); }
.type-btn.active { border-color:var(--gold); background:rgba(201,168,76,0.1); }
.type-btn .emoji { font-size:28px; display:block; margin-bottom:8px; }
.type-btn .label { font-size:12px; color:var(--text-muted); font-weight:500; }
.type-btn.active .label { color:var(--gold-light); }

/* FORM */
.form-card { background:var(--dark-2); border:1px solid rgba(255,255,255,0.06); border-radius:16px; padding:28px; }
.form-group { margin-bottom:20px; }
.form-group label { font-size:11px; color:var(--text-muted); display:block; margin-bottom:8px; text-transform:uppercase; letter-spacing:1px; }
.form-group input { width:100%; background:var(--dark-3); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:14px 16px; color:var(--text); font-size:14px; font-family:'DM Sans',sans-serif; outline:none; transition:border 0.2s; }
.form-group input:focus { border-color:var(--gold); }
.btn-submit { width:100%; padding:16px; background:linear-gradient(135deg,var(--gold),var(--gold-light)); border:none; border-radius:12px; color:var(--dark); font-size:15px; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:all 0.2s; margin-top:8px; }
.btn-submit:hover { opacity:0.9; transform:translateY(-1px); }

@media(max-width:900px) {
    .sidebar { display:none; }
    .main { margin-left:0; padding:20px; }
    .types-grid { grid-template-columns:repeat(2,1fr); }
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="logo">
        <div class="logo-icon">🏦</div>
        <span class="logo-text">NeoBank</span>
    </div>
    <nav>
        <div class="nav-label">Menu principal</div>
        <a href="dashboard.php" class="nav-item">
            <span class="nav-icon">🏠</span> <?= $t['dashboard'] ?>
        </a>
        <a href="virement.php" class="nav-item">
            <span class="nav-icon">↗️</span> <?= $t['virement'] ?>
        </a>
        <a href="historique.php" class="nav-item">
            <span class="nav-icon">📋</span> <?= $t['historique'] ?>
        </a>
        <a href="carte.php" class="nav-item">
            <span class="nav-icon">💳</span> <?= $t['ma_carte'] ?>
        </a>
        <a href="factures.php" class="nav-item active">
            <span class="nav-icon">📄</span> <?= $t['factures'] ?>
        </a>
        <a href="recharge.php" class="nav-item">
            <span class="nav-icon">📱</span> <?= $t['recharge'] ?>
        </a>
        <a href="profil.php" class="nav-item">
            <span class="nav-icon">👤</span> <?= $t['profil'] ?>
        </a>
        <div class="nav-label">Compte</div>
        <a href="logout.php" class="nav-item">
            <span class="nav-icon">🚪</span> <?= $t['deconnexion'] ?>
        </a>
    </nav>


    <div class="sidebar-footer">
        <div class="user-card">
            <div class="avatar">
                <?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?>
            </div>
            <div>
                <div class="user-name">
                    <?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?>
                </div>
                <div class="user-role">Client particulier</div>
            </div>
        </div>
    </div>
</aside>

<!-- MAIN -->
<main class="main">
    <h1 class="page-title">
        Paiement Factures
    </h1>
    <p class="page-sub">Payez vos factures en quelques secondes</p>

    <!-- SOLDE -->
    <div class="solde-box">
        <div>
            <div class="solde-label">Solde disponible</div>
            <div class="solde-val"><?= number_format($solde, 2, ',', ' ') ?> MAD</div>
        </div>
        <span style="font-size:32px;"></span>
    </div>

    <!-- ALERT -->
    <?php if ($message): ?>
    <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-error' ?>">
        <?= $isSuccess ? '✅' : '❌' ?>
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- TYPE FACTURE -->
    <div class="section-label">Type de facture</div>
    <div class="types-grid" id="typesGrid">
        <label class="type-btn active" onclick="selectType(this,'electricite')">
            <input type="radio" name="type" value="electricite"
                checked style="display:none">
            <span class="emoji">⚡</span>
            <span class="label">Électricité</span>
        </label>
        <label class="type-btn" onclick="selectType(this,'eau')">
            <input type="radio" name="type" value="eau" style="display:none">
            <span class="emoji">💧</span>
            <span class="label">Eau</span>
        </label>
        <label class="type-btn" onclick="selectType(this,'internet')">
            <input type="radio" name="type" value="internet" style="display:none">
            <span class="emoji">📶</span>
            <span class="label">Internet</span>
        </label>
        <label class="type-btn" onclick="selectType(this,'telephone')">
            <input type="radio" name="type" value="telephone" style="display:none">
            <span class="emoji">📞</span>
            <span class="label">Téléphone</span>
        </label>
    </div>

    <!-- FORMULAIRE -->
    <form method="POST">
        <div class="form-card">
            <div class="form-group">
                <label>Référence de la facture</label>
                <input type="text" name="reference"
                    placeholder="Ex: FAC-2026-001" required>
            </div>
            <div class="form-group">
                <label>Montant (MAD)</label>
                <input type="number" name="montant"
                    placeholder="0.00" step="0.01" min="1" required>
            </div>
            <button type="submit" class="btn-submit">
                Payer la facture
            </button>
        </div>
    </form>
</main>

<script>
function selectType(el, type) {
    document.querySelectorAll('.type-btn').forEach(b =>
        b.classList.remove('active'));
    el.classList.add('active');
}
</script>
</body>
</html>
