<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }
require 'config/database.php';
$u = $_SESSION['user'];

// Pagination
$page  = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Filtre type
$filtre = $_GET['type'] ?? 'tous';
$whereExtra = '';
if ($filtre === 'credit') $whereExtra = "AND t.compte_dest = {$u['compte_id']}";
if ($filtre === 'debit')  $whereExtra = "AND t.compte_source = {$u['compte_id']}";

// Total
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM transactions t WHERE (t.compte_source=? OR t.compte_dest=?) $whereExtra");
$stmtCount->execute([$u['compte_id'], $u['compte_id']]);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $limit);

// Transactions
$stmt = $pdo->prepare("
    SELECT t.*,
        CASE WHEN t.compte_source = ? THEN 'debit' ELSE 'credit' END as sens,
        c_dest.numero_compte as num_dest,
        c_src.numero_compte as num_src
    FROM transactions t
    LEFT JOIN comptes c_dest ON c_dest.id = t.compte_dest
    LEFT JOIN comptes c_src  ON c_src.id  = t.compte_source
    WHERE (t.compte_source = ? OR t.compte_dest = ?) $whereExtra
    ORDER BY t.date DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute([$u['compte_id'], $u['compte_id'], $u['compte_id']]);
$transactions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Banking — Historique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --gold:#C9A84C;--gold-light:#E8C97A;--dark:#0f172a;--dark-2:#1e293b;--dark-3:#273044;--dark-4:#252D40;--text:#F1f5f9;--text-muted:#94a3b8;--green:#4CAF82;--red:#E05C5C;--sidebar-w:260px; }
        body { font-family:'DM Sans',sans-serif; background:var(--dark); color:var(--text); min-height:100vh; display:flex; }
        .sidebar { width:var(--sidebar-w); background:var(--dark-2); border-right:1px solid rgba(255,255,255,0.06); display:flex; flex-direction:column; padding:30px 20px; position:fixed; height:100vh; }
        .logo { display:flex; align-items:center; gap:10px; padding:10px 12px; margin-bottom:40px; }
        .logo-icon { width:36px;height:36px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px; }
        .logo-text { font-family:'Playfair Display',serif;font-size:18px; }
        nav { flex:1; }
        .nav-label { font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);padding:0 12px;margin-bottom:10px;margin-top:28px; }
        .nav-item { display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:10px;text-decoration:none;color:var(--text-muted);font-size:14px;transition:all 0.2s;margin-bottom:4px; }
        .nav-item:hover,.nav-item.active { background:var(--dark-3);color:var(--text); }
        .nav-item.active { color:var(--gold); }
        .nav-icon { font-size:17px;width:20px;text-align:center; }
        .sidebar-footer { border-top:1px solid rgba(255,255,255,0.06);padding-top:20px; }
        .user-card { display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:10px; }
        .avatar { width:38px;height:38px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:600;color:var(--dark);font-size:14px;flex-shrink:0; }
        .user-name { font-size:13px;font-weight:500; }
        .user-role { font-size:11px;color:var(--text-muted); }

        .main { margin-left:var(--sidebar-w);flex:1;padding:40px; }
        .page-title { font-family:'Playfair Display',serif;font-size:28px;margin-bottom:8px; }
        .page-sub { color:var(--text-muted);font-size:14px;margin-bottom:32px; }

        .filters { display:flex; gap:10px; margin-bottom:28px; }
        .filter-btn { padding:8px 20px;border-radius:20px;border:1px solid rgba(255,255,255,0.1);background:transparent;color:var(--text-muted);font-family:'DM Sans',sans-serif;font-size:13px;cursor:pointer;text-decoration:none;transition:all 0.2s; }
        .filter-btn:hover,.filter-btn.active { background:var(--dark-3);color:var(--text);border-color:var(--gold); }
        .filter-btn.active { color:var(--gold); }

        .table-card { background:var(--dark-2);border:1px solid rgba(255,255,255,0.06);border-radius:16px;overflow:hidden; }
        table { width:100%;border-collapse:collapse; }
        thead th { padding:16px 20px;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);background:var(--dark-3);text-align:left;font-weight:500; }
        tbody tr { border-bottom:1px solid rgba(255,255,255,0.05);transition:background 0.2s; }
        tbody tr:last-child { border-bottom:none; }
        tbody tr:hover { background:rgba(255,255,255,0.02); }
        td { padding:16px 20px;font-size:14px; }

        .badge-type { display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:500; }
        .badge-credit { background:rgba(76,175,130,0.12);color:var(--green); }
        .badge-debit  { background:rgba(224,92,92,0.12); color:var(--red); }

        .amount-credit { color:var(--green);font-weight:500; }
        .amount-debit  { color:var(--red);font-weight:500; }

        .text-muted { color:var(--text-muted);font-size:13px; }

        .pagination { display:flex;justify-content:center;gap:8px;margin-top:28px; }
        .page-btn { padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:var(--dark-2);color:var(--text-muted);text-decoration:none;font-size:14px;transition:all 0.2s; }
        .page-btn:hover,.page-btn.active { background:var(--dark-3);color:var(--gold);border-color:var(--gold); }

        .empty-state { text-align:center;padding:60px;color:var(--text-muted); }
        .empty-icon { font-size:48px;margin-bottom:16px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="logo"><div class="logo-icon">🏦</div><span class="logo-text">NeoBank</span></div>
   <nav>
    <div class="nav-label">Menu principal</div>
    <a href="dashboard.php" class="nav-item"><span class="nav-icon">🏠</span> Tableau de bord</a>
    <a href="virement.php" class="nav-item "><span class="nav-icon">↗️</span> Virement</a>
    <a href="historique.php" class="nav-item active"><span class="nav-icon">📋</span> Historique</a>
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
            <div><div class="user-name"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div><div class="user-role">Client particulier</div></div>
        </div>
    </div>
</aside>

<main class="main">
    <h1 class="page-title">Historique des transactions</h1>
    <p class="page-sub"><?= $total ?> opération(s) trouvée(s)</p>

    <div class="filters">
        <a href="?type=tous" class="filter-btn <?= $filtre==='tous'?'active':'' ?>">Toutes</a>
        <a href="?type=credit" class="filter-btn <?= $filtre==='credit'?'active':'' ?>">💚 Entrées</a>
        <a href="?type=debit"  class="filter-btn <?= $filtre==='debit'?'active':'' ?>">🔴 Sorties</a>
    </div>

    <div class="table-card">
        <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <p>Aucune transaction à afficher</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Compte</th>
                        <th>Date</th>
                        <th>Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td>
                            <span class="badge-type <?= $tx['sens']==='credit'?'badge-credit':'badge-debit' ?>">
                                <?= $tx['sens']==='credit' ? '↙ Crédit' : '↗ Débit' ?>
                            </span>
                        </td>
                        <td>
                            <?= htmlspecialchars($tx['description'] ?: ucfirst($tx['type'])) ?>
                            <div class="text-muted"><?= ucfirst($tx['type']) ?></div>
                        </td>
                        <td class="text-muted">
                            <?= $tx['sens']==='debit' ? $tx['num_dest'] : $tx['num_src'] ?>
                        </td>
                        <td class="text-muted"><?= date('d/m/Y H:i', strtotime($tx['date'])) ?></td>
                        <td class="<?= $tx['sens']==='credit'?'amount-credit':'amount-debit' ?>">
                            <?= $tx['sens']==='credit'?'+':'-' ?><?= number_format($tx['montant'],2,',',' ') ?> MAD
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=<?=$i?>&type=<?=$filtre?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</main>

</body>
</html>
