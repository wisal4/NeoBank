<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
require 'config/database.php';
$u = $_SESSION['user'];
$user_id = $u['id'];

// Récupérer user + compte + carte
$stmt = $pdo->prepare("SELECT u.*, c.id as compte_id, c.numero_compte, c.solde, c.type_compte 
    FROM users u 
    JOIN comptes c ON c.user_id = u.id 
    WHERE u.id = ?");
$stmt->execute([$user_id]);
$data = $stmt->fetch();

$stmt2 = $pdo->prepare("SELECT * FROM cartes WHERE user_id = ? LIMIT 1");
$stmt2->execute([$user_id]);
$carte = $stmt2->fetch();

// Générer IBAN / BIC / RIB
$iban = 'MA64 ' . chunk_split(str_pad($user_id * 7 + 1000000, 20, '0', STR_PAD_LEFT), 4, ' ');
$bic  = 'NEOBBKMA';
$rib  = '007 ' . str_pad($user_id, 8, '0', STR_PAD_LEFT) . ' ' . ($data['numero_compte'] ?? '');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ma Carte — NeoBank</title>
<style>
:root {
    --gold: #c9a84c;
    --dark: #0f172a;
    --dark2: #1e293b;
    --dark3: #273044;
    --dark4: #3d5070;
    --text: #f1f5f9;
    --muted: #94a3b8;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { background: var(--dark); color: var(--text); font-family: 'Segoe UI', sans-serif; min-height: 100vh; }

/* NAV */
nav {
    background: var(--dark2);
    padding: 16px 32px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(232,201,122,0.2);
}
.nav-logo { display: flex; align-items: center; gap: 10px; }
.nav-logo .icon {
    background: var(--gold);
    width: 36px; height: 36px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
}
.nav-logo span { font-weight: 700; font-size: 18px; color: white; }
.nav-links a {
    color: var(--muted);
    text-decoration: none;
    margin-left: 24px;
    font-size: 14px;
    transition: color 0.2s;
}
.nav-links a:hover, .nav-links a.active { color: var(--gold); }

/* MAIN */
.container { max-width: 1000px; margin: 0 auto; padding: 32px 20px; }
h1 { font-size: 24px; margin-bottom: 28px; }
h1 span { color: var(--gold); }

/* CARTE SCENE 3D */
.card-scene {
    perspective: 1000px;
    width: 420px;
    height: 265px;
    margin: 0 auto 40px;
    cursor: pointer;
}
.card-flip {
    width: 100%; height: 100%;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
}
.card-scene.flipped .card-flip { transform: rotateY(180deg); }
.card-face {
    position: absolute;
    width: 100%; height: 100%;
    border-radius: 20px;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    overflow: hidden;
}

/* RECTO */
.card-front {
    background: linear-gradient(135deg, #1a3a6b 0%, #0d1f3c 50%, #051428 100%);
    box-shadow: 0 20px 60px rgba(232,201,122,0.25), 0 10px 30px rgba(0,0,0,0.5);
    padding: 28px;
    display: flex;
    flex-direction: column;
}
.card-front.mastercard {
    background: linear-gradient(135deg, #6b1a1a 0%, #3c0d0d 50%, #1a0505 100%);
    box-shadow: 0 20px 60px rgba(200,50,50,0.25), 0 10px 30px rgba(0,0,0,0.5);
}

/* Cercles déco */
.card-front::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 220px; height: 220px;
    border-radius: 50%;
    background: rgba(255,255,255,0.04);
}
.card-front::after {
    content: '';
    position: absolute;
    bottom: -40px; left: 60px;
    width: 160px; height: 160px;
    border-radius: 50%;
    background: rgba(232,201,122,0.06);
}

.card-row1 { display: flex; justify-content: space-between; align-items: center; }
.bank-logo {
    display: flex; align-items: center; gap: 8px;
}
.bank-logo .logo-icon {
    width: 38px; height: 38px;
    background: var(--gold);
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
}
.bank-logo .bank-name {
    font-size: 15px; font-weight: 700;
    color: white; letter-spacing: 1px;
}
.card-network {
    font-size: 28px; font-weight: 900;
    color: white; letter-spacing: 3px;
    font-style: italic;
    text-shadow: 0 2px 8px rgba(0,0,0,0.3);
}
.card-network.mc { font-style: normal; }

/* PUCE */
.chip-row { display: flex; align-items: center; gap: 10px; margin-top: 14px; }
.chip {
    width: 50px; height: 38px;
    background: linear-gradient(135deg, #E8C97A, #c8a84b);
    border-radius: 7px;
    position: relative;
    box-shadow: 0 3px 8px rgba(0,0,0,0.4);
}
.chip::before {
    content: '';
    position: absolute;
    top: 50%; left: 0; right: 0;
    height: 1px;
    background: rgba(0,0,0,0.3);
    transform: translateY(-30%);
}
.chip::after {
    content: '';
    position: absolute;
    top: 30%; left: 50%; right: 0; bottom: 0;
    width: 1px;
    background: rgba(0,0,0,0.3);
}
.chip-inner {
    position: absolute;
    top: 20%; left: 20%; right: 20%; bottom: 20%;
    border: 1px solid rgba(0,0,0,0.25);
    border-radius: 3px;
}
.wifi-icon { font-size: 20px; color: rgba(255,255,255,0.45); }

/* NUMÉRO */
.card-number {
    font-size: 20px; letter-spacing: 3px;
    color: white; font-weight: 300;
    margin-top: auto; margin-bottom: 12px;
    text-shadow: 0 1px 3px rgba(0,0,0,0.3);
}

/* INFOS BAS */
.card-bottom { display: flex; justify-content: space-between; align-items: flex-end; }
.card-info-group label {
    font-size: 9px; letter-spacing: 1.5px;
    color: rgba(255,255,255,0.4); display: block;
    text-transform: uppercase; margin-bottom: 3px;
}
.card-info-group span {
    font-size: 13px; color: white;
    font-weight: 500; letter-spacing: 0.5px;
}
.card-blocked-overlay {
    position: absolute; inset: 0;
    background: rgba(0,0,0,0.6);
    display: flex; align-items: center; justify-content: center;
    border-radius: 20px;
}
.card-blocked-overlay span {
    font-size: 32px; font-weight: 900;
    color: #ff4444; letter-spacing: 5px;
    text-shadow: 0 0 20px rgba(255,68,68,0.5);
}

/* VERSO */
.card-back {
    background: linear-gradient(135deg, #051428 0%, #0d1f3c 50%, #1a3a6b 100%);
    box-shadow: 0 20px 60px rgba(232,201,122,0.25), 0 10px 30px rgba(0,0,0,0.5);
    transform: rotateY(180deg);
    display: flex;
    flex-direction: column;
}
.mag-strip { height: 50px; background: #0a0a0a; margin-top: 28px; }
.signature-row {
    display: flex; align-items: center; gap: 10px;
    padding: 14px 24px;
}
.signature-band {
    flex: 1; height: 38px;
    background: white;
    border-radius: 4px;
    display: flex; align-items: center;
    padding: 0 10px;
}
.signature-band span {
    font-size: 10px; color: #aaa;
    font-style: italic;
}
.cvv-box {
    width: 60px; height: 38px;
    background: white;
    border-radius: 4px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; font-weight: 700;
    color: #111; letter-spacing: 2px;
}
.card-back-text {
    font-size: 9px; color: rgba(255,255,255,0.3);
    text-align: center; padding: 0 24px;
    line-height: 1.6;
}
.card-back-visa {
    font-size: 20px; font-weight: 900;
    font-style: italic; color: rgba(255,255,255,0.35);
    text-align: right; padding: 0 24px;
    margin-top: auto; padding-bottom: 16px;
}

/* HINT */
.flip-hint {
    text-align: center;
    color: var(--muted); font-size: 12px;
    margin-bottom: 36px;
}
.flip-hint span { color: var(--gold); cursor: pointer; text-decoration: underline; }

/* GRILLE INFOS */
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
.info-box {
    background: var(--dark2);
    border: 1px solid rgba(232,201,122,0.15);
    border-radius: 14px;
    padding: 18px 20px;
    position: relative;
}
.info-box .copy-btn {
    position: absolute; top: 12px; right: 12px;
    background: rgba(232,201,122,0.1);
    border: 1px solid rgba(232,201,122,0.3);
    color: var(--gold);
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    cursor: pointer;
    transition: background 0.2s;
}
.info-box .copy-btn:hover { background: rgba(232,201,122,0.2); }
.info-box label {
    font-size: 11px; color: var(--muted);
    text-transform: uppercase; letter-spacing: 1px;
    display: block; margin-bottom: 6px;
}
.info-box .value {
    font-size: 15px; color: var(--text);
    font-weight: 600; letter-spacing: 0.5px;
    word-break: break-all;
}
.info-box.full { grid-column: span 2; }
.info-box.gold { border-color: rgba(232,201,122,0.4); }
.info-box.gold .value { color: var(--gold); }

/* STATUT BADGE */
.status-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px; font-weight: 600;
}
.status-badge.active { background: rgba(34,197,94,0.15); color: #4ade80; border: 1px solid rgba(34,197,94,0.3); }
.status-badge.blocked { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }

/* ACTIONS */
.actions { display: flex; gap: 12px; margin-bottom: 32px; flex-wrap: wrap; }
.btn {
    padding: 12px 24px;
    border-radius: 12px;
    border: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: flex; align-items: center; gap: 8px;
    text-decoration: none;
}
.btn-gold { background: var(--gold); color: #111; }
.btn-gold:hover { background: #f5dfa0; transform: translateY(-1px); }
.btn-red { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
.btn-red:hover { background: rgba(239,68,68,0.25); }
.btn-outline { background: transparent; color: var(--gold); border: 1px solid var(--gold); }
.btn-outline:hover { background: rgba(232,201,122,0.1); }

/* SECTION TITRE */
.section-title {
    font-size: 15px; font-weight: 700;
    color: var(--gold); margin-bottom: 16px;
    display: flex; align-items: center; gap: 8px;
}

/* TOAST */
.toast {
    position: fixed; bottom: 30px; right: 30px;
    background: #1a3a2a; border: 1px solid #4ade80;
    color: #4ade80; padding: 12px 20px;
    border-radius: 10px; font-size: 13px;
    transform: translateY(80px); opacity: 0;
    transition: all 0.3s; z-index: 999;
}
.toast.show { transform: translateY(0); opacity: 1; }

@media(max-width:700px) {
    .card-scene { width: 100%; height: 220px; }
    .info-grid { grid-template-columns: 1fr; }
    .info-box.full { grid-column: span 1; }
    nav { padding: 12px 16px; }
    .nav-links { display: none; }
}
</style>
</head>
<body>

<nav>
    <div class="nav-logo">
        <div class="icon">🏛️</div>
        <span>NeoBank</span>
    </div>
    <div class="nav-links">
         <a href="dashboard.php" class="nav-link">🏠 Tableau de bord</a>
         <a href="virement.php" class="nav-link">↗️ Virement</a>
         <a href="historique.php" class="nav-link">📋 Historique</a>
         <a href="carte.php" class="nav-link active">💳 Ma Carte</a>
         <a href="factures.php" class="nav-link ">📄 Factures</a>
         <a href="recharge.php" class="nav-link">📱 Recharge</a>
         <a href="profil.php" class="nav-link">👤 Profil</a>
         <a href="logout.php" class="nav-link">🚪 Déconnexion</a>
    </div>
</nav>

<div class="container">
    <h1>Ma Carte Bancaire</h1>

    <?php if ($carte): ?>

    <!-- CARTE 3D -->
    <div class="card-scene" id="cardScene" onclick="this.classList.toggle('flipped')">
        <div class="card-flip">
            <!-- RECTO -->
            <div class="card-face card-front <?= $carte['type_carte'] === 'mastercard' ? 'mastercard' : '' ?>">
                <?php if ($carte['statut'] === 'bloquee'): ?>
                <div class="card-blocked-overlay"><span>BLOQUÉE</span></div>
                <?php endif; ?>
                <div class="card-row1">
                    <div class="bank-logo">
                        <div class="logo-icon">🏛️</div>
                        <span class="bank-name">NeoBank</span>
                    </div>
                    <div class="card-network <?= $carte['type_carte'] === 'mastercard' ? 'mc' : '' ?>">
                        <?= $carte['type_carte'] === 'visa' ? 'VISA' : 'MASTERCARD' ?>
                    </div>
                </div>
                <div class="chip-row">
                    <div class="chip"><div class="chip-inner"></div></div>
                    <div class="wifi-icon">📶</div>
                </div>
                <div class="card-number"><?= htmlspecialchars($carte['numero_carte']) ?></div>
                <div class="card-bottom">
                    <div class="card-info-group">
                        <label>Titulaire</label>
                        <span><?= strtoupper($data['prenom'] . ' ' . $data['nom']) ?></span>
                    </div>
                    <div class="card-info-group">
                        <label>Expire</label>
                        <span><?= htmlspecialchars($carte['date_expiration']) ?></span>
                    </div>
                    <div class="card-info-group">
                        <label>Type</label>
                        <span><?= strtoupper($data['type_compte']) ?></span>
                    </div>
                </div>
            </div>

            <!-- VERSO -->
            <div class="card-face card-back">
                <div class="mag-strip"></div>
                <div class="signature-row">
                    <div class="signature-band">
                        <span>Authorized Signature — Not Valid Unless Signed</span>
                    </div>
                    <div class="cvv-box"><?= htmlspecialchars($carte['cvv']) ?></div>
                </div>
                <p class="card-back-text">
                    Cette carte est la propriété exclusive de NeoBank S.A. Son utilisation est soumise aux
                    conditions générales en vigueur. En cas de perte ou de vol, appelez immédiatement le
                    +212 5XX-XXXXXX ou bloquez-la depuis votre espace client.
                </p>
                <div class="card-back-visa">
                    <?= $carte['type_carte'] === 'visa' ? 'VISA' : 'MASTERCARD' ?>
                </div>
            </div>
        </div>
    </div>

    <p class="flip-hint">
        Cliquez sur la carte pour la retourner •
        <span onclick="document.getElementById('cardScene').classList.toggle('flipped')">
            Voir le CVV
        </span>
    </p>

    <!-- STATUT + ACTIONS -->
    <div style="margin-bottom:20px; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
        <span class="status-badge <?= $carte['statut'] === 'active' ? 'active' : 'blocked' ?>">
            <?= $carte['statut'] === 'active' ? '● Carte active' : '● Carte bloquée' ?>
        </span>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="toggle_carte">
            <input type="hidden" name="carte_id" value="<?= $carte['id'] ?>">
            <input type="hidden" name="statut"
                value="<?= $carte['statut'] === 'active' ? 'bloquee' : 'active' ?>">
            <button type="submit"
                class="btn <?= $carte['statut'] === 'active' ? 'btn-red' : 'btn-gold' ?>">
                <?= $carte['statut'] === 'active' ? '🔒 Bloquer la carte' : '🔓 Débloquer la carte' ?>
            </button>
        </form>
    </div>

    <!-- INFORMATIONS COMPLÈTES -->
    <div class="section-title">💳 Informations de la carte</div>
    <div class="info-grid">
        <div class="info-box">
            <label>Numéro de carte</label>
            <div class="value" id="cardNum"><?= htmlspecialchars($carte['numero_carte']) ?></div>
            <button class="copy-btn" onclick="copyVal('cardNum')">Copier</button>
        </div>
        <div class="info-box">
            <label>Date d'expiration</label>
            <div class="value"><?= htmlspecialchars($carte['date_expiration']) ?></div>
        </div>
        <div class="info-box">
            <label>Type de carte</label>
            <div class="value"><?= strtoupper($carte['type_carte']) ?></div>
        </div>
        <div class="info-box">
            <label>CVV</label>
            <div class="value" id="cvvVal">***
                <span style="font-size:11px; color:var(--gold); cursor:pointer; margin-left:8px;"
                    onclick="toggleCvv()">Afficher</span>
            </div>
        </div>
        <div class="info-box">
            <label>Titulaire</label>
            <div class="value"><?= strtoupper($data['prenom'] . ' ' . $data['nom']) ?></div>
        </div>
        <div class="info-box">
            <label>Statut</label>
            <div class="value">
                <span class="status-badge <?= $carte['statut'] === 'active' ? 'active' : 'blocked' ?>">
                    <?= $carte['statut'] === 'active' ? '● Active' : '● Bloquée' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- INFORMATIONS BANCAIRES -->
    <div class="section-title">🏦 Informations bancaires (RIB / IBAN)</div>
    <div class="info-grid">
        <div class="info-box full gold">
            <label>IBAN</label>
            <div class="value" id="ibanVal"><?= trim($iban) ?></div>
            <button class="copy-btn" onclick="copyVal('ibanVal')">Copier</button>
        </div>
        <div class="info-box">
            <label>BIC / SWIFT</label>
            <div class="value" id="bicVal"><?= $bic ?></div>
            <button class="copy-btn" onclick="copyVal('bicVal')">Copier</button>
        </div>
        <div class="info-box">
            <label>Numéro de compte</label>
            <div class="value" id="numCompte"><?= htmlspecialchars($data['numero_compte']) ?></div>
            <button class="copy-btn" onclick="copyVal('numCompte')">Copier</button>
        </div>
        <div class="info-box full">
            <label>RIB</label>
            <div class="value" id="ribVal"><?= $rib ?></div>
            <button class="copy-btn" onclick="copyVal('ribVal')">Copier</button>
        </div>
        <div class="info-box">
            <label>Type de compte</label>
            <div class="value"><?= strtoupper($data['type_compte']) ?></div>
        </div>
        <div class="info-box">
            <label>Solde disponible</label>
            <div class="value" style="color:var(--gold)">
                <?= number_format($data['solde'], 2) ?> MAD
            </div>
        </div>
    </div>

    <!-- ACTIONS RAPIDES -->
    <div class="section-title">⚡ Actions rapides</div>
    <div class="actions">
        <a href="virement.php" class="btn btn-gold">Faire un virement</a>
        <a href="historique.php" class="btn btn-outline">Voir l'historique</a>
        <button class="btn btn-outline" onclick="window.print()">Imprimer le RIB</button>
    </div>

    <?php else: ?>
    <div style="background:var(--dark2); border-radius:14px; padding:40px; text-align:center;">
        <p style="color:var(--muted); margin-bottom:16px;">Aucune carte bancaire associée.</p>
        <a href="dashboard.php" class="btn btn-gold">Retour au dashboard</a>
    </div>
    <?php endif; ?>
</div>

<!-- TOAST -->
<div class="toast" id="toast">✅ Copié dans le presse-papier !</div>

<?php
// Traitement toggle carte
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'toggle_carte') {
        $stmt = $pdo->prepare("UPDATE cartes SET statut = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$_POST['statut'], $_POST['carte_id'], $user_id]);
        header('Location: carte.php');
        exit;
    }
}
?>

<script>
function copyVal(id) {
    const text = document.getElementById(id).innerText.replace('Afficher','').trim();
    navigator.clipboard.writeText(text).then(() => {
        const toast = document.getElementById('toast');
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2500);
    });
}

const realCvv = '<?= htmlspecialchars($carte['cvv'] ?? '') ?>';
let cvvVisible = false;
function toggleCvv() {
    cvvVisible = !cvvVisible;
    const el = document.getElementById('cvvVal');
    el.innerHTML = cvvVisible
        ? `${realCvv} <span style="font-size:11px;color:var(--gold);cursor:pointer;margin-left:8px;" onclick="toggleCvv()">Masquer</span>`
        : `*** <span style="font-size:11px;color:var(--gold);cursor:pointer;margin-left:8px;" onclick="toggleCvv()">Afficher</span>`;
}
</script>

</body>
</html>