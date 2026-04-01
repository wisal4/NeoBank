<aside class="sidebar" style="<?= $dir === 'rtl' ? 'right:0;left:auto;border-right:none;border-left:1px solid #1e293b;' : '' ?>">
    <div class="logo">
        <span class="logo-icon">🏦</span>
        <span class="logo-text">NeoBank</span>
    </div>
    <nav>
        <div class="nav-section">Menu</div>
        <a href="dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">🏠 <?= $t['dashboard'] ?></a>
        <a href="virement.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'virement.php' ? 'active' : '' ?>">↗️ <?= $t['virement'] ?></a>
        <a href="historique.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'historique.php' ? 'active' : '' ?>">📋 <?= $t['historique'] ?></a>
        <a href="carte.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'carte.php' ? 'active' : '' ?>">💳 <?= $t['ma_carte'] ?></a>
        <a href="factures.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'factures.php' ? 'active' : '' ?>">📄 <?= $t['factures'] ?></a>
        <a href="recharge.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'recharge.php' ? 'active' : '' ?>">📱 <?= $t['recharge'] ?></a>
        <a href="profil.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profil.php' ? 'active' : '' ?>">👤 <?= $t['profil'] ?></a>
        <div class="nav-section">Compte</div>
        <a href="logout.php" class="nav-link">🚪 <?= $t['deconnexion'] ?></a>
    </nav>

    <!-- SÉLECTEUR LANGUE -->
    <div style="padding: 12px; margin-top: 12px;">
        <div style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">Langue</div>
        <div style="display:flex;gap:6px;">
            <a href="?lang=fr" style="flex:1;text-align:center;padding:6px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:600;
                background:<?= $lang==='fr' ? 'rgba(232,201,122,0.15)' : 'transparent' ?>;
                color:<?= $lang==='fr' ? 'var(--gold)' : 'var(--muted)' ?>;
                border:1px solid <?= $lang==='fr' ? 'rgba(232,201,122,0.4)' : 'transparent' ?>;">
                🇫🇷 FR
            </a>
            <a href="?lang=ar" style="flex:1;text-align:center;padding:6px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:600;
                background:<?= $lang==='ar' ? 'rgba(232,201,122,0.15)' : 'transparent' ?>;
                color:<?= $lang==='ar' ? 'var(--gold)' : 'var(--muted)' ?>;
                border:1px solid <?= $lang==='ar' ? 'rgba(232,201,122,0.4)' : 'transparent' ?>;">
                🇲🇦 AR
            </a>
            <a href="?lang=en" style="flex:1;text-align:center;padding:6px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:600;
                background:<?= $lang==='en' ? 'rgba(232,201,122,0.15)' : 'transparent' ?>;
                color:<?= $lang==='en' ? 'var(--gold)' : 'var(--muted)' ?>;
                border:1px solid <?= $lang==='en' ? 'rgba(232,201,122,0.4)' : 'transparent' ?>;">
                🇬🇧 EN
            </a>
        </div>
    </div>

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