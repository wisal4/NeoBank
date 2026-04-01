<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
require 'config/lang.php';
$u = $_SESSION['user'];

// Solde à jour
$stmt = $pdo->prepare("SELECT solde FROM comptes WHERE id = ?");
$stmt->execute([$u['compte_id']]);
$solde = $stmt->fetchColumn();

// 5 dernières transactions
$stmt2 = $pdo->prepare("
    SELECT t.*, CASE WHEN t.compte_source = ? THEN 'debit' ELSE 'credit' END as sens
    FROM transactions t
    WHERE t.compte_source = ? OR t.compte_dest = ?
    ORDER BY t.date DESC LIMIT 5
");
$stmt2->execute([$u['compte_id'], $u['compte_id'], $u['compte_id']]);
$transactions = $stmt2->fetchAll();

// Nombre de transactions ce mois
$stmt3 = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE (compte_source=? OR compte_dest=?) AND MONTH(date)=MONTH(NOW())");
$stmt3->execute([$u['compte_id'], $u['compte_id']]);
$nbTx = $stmt3->fetchColumn();

// Total débité ce mois
$stmt4 = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM transactions WHERE compte_source=? AND MONTH(date)=MONTH(NOW())");
$stmt4->execute([$u['compte_id']]);
$totalDebit = number_format($stmt4->fetchColumn(), 2, ',', ' ');
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NeoBank — <?= $t['dashboard'] ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --gold: #C9A84C; --dark: #0f172a;
            --dark2: #1e293b; --dark3: #273044;
            --text: #f1f5f9; --muted: #94a3b8;
            --green: #4ade80; --red: #f87171;
            --sidebar: 240px;
        }
        body { font-family: Arial, sans-serif; background: var(--dark); color: var(--text); display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar); background: var(--dark2); border-right: 1px solid #1e293b; display: flex; flex-direction: column; padding: 28px 16px; position: fixed; height: 100vh; overflow-y: auto; }
        <?php if($dir === 'rtl'): ?>
        .sidebar { right: 0; left: auto; border-right: none; border-left: 1px solid #1e293b; }
        .main { margin-left: 0; margin-right: var(--sidebar); }
        <?php endif; ?>
        .logo { display: flex; align-items: center; gap: 10px; padding: 8px 12px; margin-bottom: 36px; }
        .logo-icon { font-size: 24px; }
        .logo-text { font-size: 18px; font-weight: bold; color: var(--gold); }
        .nav-section { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: var(--muted); padding: 0 12px; margin: 24px 0 8px; }
        .nav-link { display: flex; align-items: center; gap: 10px; padding: 11px 14px; border-radius: 8px; text-decoration: none; color: var(--muted); font-size: 14px; margin-bottom: 3px; transition: all 0.2s; }
        .nav-link:hover, .nav-link.active { background: var(--dark3); color: var(--text); }
        .nav-link.active { color: var(--gold); }
        .sidebar-bottom { border-top: 1px solid #273044; padding-top: 16px; margin-top: auto; }
        .user-row { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; }
        .avatar { width: 36px; height: 36px; background: var(--gold); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--dark); font-size: 13px; flex-shrink: 0; }
        .u-name { font-size: 13px; font-weight: 500; }
        .u-role { font-size: 11px; color: var(--muted); }

        /* LANG SELECTOR */
        .lang-box { padding: 12px; margin-top: 8px; }
        .lang-label { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
        .lang-btns { display: flex; gap: 6px; }
        .lang-btn { flex: 1; text-align: center; padding: 6px 4px; border-radius: 7px; text-decoration: none; font-size: 11px; font-weight: 600; color: var(--muted); border: 1px solid transparent; transition: all 0.2s; }
        .lang-btn:hover { color: var(--gold); }
        .lang-btn.active { background: rgba(201,168,76,0.15); color: var(--gold); border-color: rgba(201,168,76,0.4); }

        /* MAIN */
        .main { margin-left: var(--sidebar); flex: 1; padding: 36px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 36px; }
        .page-title { font-size: 26px; font-weight: bold; }
        .page-sub { color: var(--muted); font-size: 13px; margin-top: 4px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; background: var(--gold); border: none; border-radius: 8px; color: var(--dark); font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #E8C97A; }

        /* STATS */
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-bottom: 28px; }
        .card { background: var(--dark2); border: 1px solid #273044; border-radius: 14px; padding: 22px; }
        .card.gold-card { border-color: rgba(201,168,76,0.3); }
        .card-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 10px; }
        .card-value { font-size: 30px; font-weight: bold; }
        .card-value.gold { color: var(--gold); }
        .card-sub { font-size: 12px; color: var(--muted); margin-top: 6px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; margin-top: 8px; }
        .badge-green { background: rgba(74,222,128,0.12); color: var(--green); }
        .badge-red   { background: rgba(248,113,113,0.12); color: var(--red); }

        /* GRID */
        .grid2 { display: grid; grid-template-columns: 1fr 300px; gap: 22px; }
        .section-card { background: var(--dark2); border: 1px solid #273044; border-radius: 14px; padding: 22px; }
        .section-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
        .section-title { font-size: 15px; font-weight: 600; }
        .section-link { font-size: 13px; color: var(--gold); text-decoration: none; }

        /* TRANSACTIONS */
        .tx-item { display: flex; align-items: center; gap: 12px; padding: 13px 0; border-bottom: 1px solid #1e293b; }
        .tx-item:last-child { border-bottom: none; }
        .tx-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
        .tx-icon.credit { background: rgba(74,222,128,0.12); }
        .tx-icon.debit  { background: rgba(248,113,113,0.12); }
        .tx-desc { font-size: 14px; }
        .tx-date { font-size: 12px; color: var(--muted); }
        .tx-amount { margin-left: auto; font-size: 14px; font-weight: 600; }
        .tx-amount.credit { color: var(--green); }
        .tx-amount.debit  { color: var(--red); }
        .empty { text-align: center; padding: 40px; color: var(--muted); font-size: 14px; }

        /* ACTIONS */
        .actions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .action-btn { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 20px; background: var(--dark3); border: 1px solid #334155; border-radius: 10px; text-decoration: none; color: var(--text); font-size: 13px; font-weight: 500; transition: all 0.2s; }
        .action-btn:hover { border-color: var(--gold); color: var(--gold); }
        .action-emoji { font-size: 22px; }

        @media(max-width:900px) {
            .sidebar { display: none; }
            .main { margin-left: 0; margin-right: 0; padding: 20px; }
            .stats { grid-template-columns: 1fr; }
            .grid2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="logo">
        <span class="logo-icon">🏦</span>
        <span class="logo-text">NeoBank</span>
    </div>
    <nav>
        <div class="nav-section">Menu PRINCIPAL</div>
        <a href="dashboard.php" class="nav-link active">🏠 <?= $t['dashboard'] ?></a>
        <a href="virement.php"  class="nav-link">↗️ <?= $t['virement'] ?></a>
        <a href="historique.php" class="nav-link">📋 <?= $t['historique'] ?></a>
        <a href="carte.php" class="nav-link">💳 <?= $t['ma_carte'] ?></a>
        <a href="factures.php" class="nav-link">📄 <?= $t['factures'] ?></a>
        <a href="recharge.php" class="nav-link">📱 <?= $t['recharge'] ?></a>
        <a href="profil.php" class="nav-link">👤 <?= $t['profil'] ?></a>
        <div class="nav-label">Paramètres</div>
        <a href="logout.php" class="nav-link">🚪 <?= $t['deconnexion'] ?></a>
    </nav>


    <div class="sidebar-bottom">
        <div class="user-row">
            <div class="avatar"><?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?></div>
            <div>
                <div class="u-name"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div>
                <div class="u-role">Client</div>
            </div>
        </div>
    </div>
</aside>

<!-- MAIN -->
<main class="main">
    <div class="topbar">
        <div>
            <div class="page-title"><?= $t['bonjour'] ?>, <?= htmlspecialchars($u['prenom']) ?></div>
            <div class="page-sub"><?= date('d/m/Y') ?></div>
        </div>
        <a href="virement.php" class="btn">↗ <?= $t['nouveau_virement'] ?></a>
    </div>

    <!-- STATS -->
    <div class="stats">
        <div class="card gold-card">
            <div class="card-label"><?= $t['solde'] ?></div>
            <div class="card-value gold"><?= number_format($solde, 2, ',', ' ') ?> MAD</div>
            <div class="card-sub"><?= htmlspecialchars($u['numero_compte']) ?></div>
            <span class="badge badge-green">● Actif</span>
        </div>
        <div class="card">
            <div class="card-label"><?= $t['transactions'] ?></div>
            <div class="card-value"><?= $nbTx ?></div>
            <div class="card-sub">opérations</div>
        </div>
        <div class="card">
            <div class="card-label"><?= $t['total_debit'] ?></div>
            <div class="card-value"><?= $totalDebit ?> MAD</div>
            <span class="badge badge-red">↓ Sorties</span>
        </div>
    </div>

    <!-- CONTENU -->
    <div class="grid2">
        <!-- TRANSACTIONS -->
        <div class="section-card">
            <div class="section-top">
                <span class="section-title"><?= $t['dernieres_tx'] ?></span>
                <a href="historique.php" class="section-link"><?= $t['voir_tout'] ?></a>
            </div>
            <?php if (empty($transactions)): ?>
                <div class="empty">💳 <?= $t['aucune_tx'] ?></div>
            <?php else: ?>
                <?php foreach ($transactions as $tx): ?>
                    <?php
                        $sens = $tx['sens'];
                        $icon = $sens === 'credit' ? '↙️' : '↗️';
                        $sign = $sens === 'credit' ? '+' : '-';
                        $date = date('d/m/Y H:i', strtotime($tx['date']));
                    ?>
                    <div class="tx-item">
                        <div class="tx-icon <?= $sens ?>"><?= $icon ?></div>
                        <div>
                            <div class="tx-desc"><?= htmlspecialchars($tx['description'] ?: ucfirst($tx['type'])) ?></div>
                            <div class="tx-date"><?= $date ?></div>
                        </div>
                        <div class="tx-amount <?= $sens ?>">
                            <?= $sign ?><?= number_format($tx['montant'], 2, ',', ' ') ?> MAD
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- ACTIONS RAPIDES -->
        <div class="section-card">
            <div class="section-top">
                <span class="section-title"><?= $t['actions'] ?></span>
            </div>
            <div class="actions-grid">
                <a href="virement.php" class="action-btn">
                    <span class="action-emoji">↗️</span>
                    <?= $t['virement'] ?>
                </a>
                <a href="historique.php" class="action-btn">
                    <span class="action-emoji">📋</span>
                    <?= $t['historique'] ?>
                </a>
                <a href="carte.php" class="action-btn">
                    <span class="action-emoji">💳</span>
                    <?= $t['ma_carte'] ?>
                </a>
                <a href="factures.php" class="action-btn">
                    <span class="action-emoji">📄</span>
                    <?= $t['factures'] ?>
                </a>
                <a href="recharge.php" class="action-btn">
                    <span class="action-emoji">📱</span>
                    <?= $t['recharge'] ?>
                </a>
                <a href="logout.php" class="action-btn">
                    <span class="action-emoji">🚪</span>
                    <?= $t['deconnexion'] ?>
                </a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
