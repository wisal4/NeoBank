<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NeoBank — Votre banque digitale</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
:root {
    --gold: #E8C97A;
    --dark: #1a2540;
    --dark2: #243352;
    --dark3: #2d3d60;
    --text: #f1f5f9;
    --muted: #a8b8d0;
}
body {
    background: linear-gradient(160deg, #0d1b35 0%, #1a2540 50%, #243352 100%);
    color: var(--text);
    font-family: 'Segoe UI', sans-serif;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* NAV */
nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 60px;
    border-bottom: 1px solid rgba(232,201,122,0.15);
}
.nav-logo { display: flex; align-items: center; gap: 10px; }
.nav-logo .icon {
    width: 40px; height: 40px;
    background: var(--gold);
    border-radius: 10px;
    display: flex; align-items: center;
    justify-content: center; font-size: 20px;
}
.nav-logo span { font-size: 20px; font-weight: 800; color: white; letter-spacing: 1px; }
.nav-btns { display: flex; align-items: center; gap: 12px; }

/* LANGUE */
.lang-selector {
    display: flex; gap: 4px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(232,201,122,0.2);
    border-radius: 10px;
    padding: 4px;
}
.lang-btn {
    padding: 6px 12px;
    border: none; border-radius: 7px;
    background: transparent;
    color: var(--muted);
    font-size: 13px; font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}
.lang-btn:hover { color: var(--gold); }
.lang-btn.active {
    background: rgba(232,201,122,0.15);
    color: var(--gold);
    border: 1px solid rgba(232,201,122,0.3);
}

.btn-outline {
    padding: 10px 24px;
    border: 1.5px solid var(--gold);
    border-radius: 10px;
    color: var(--gold);
    text-decoration: none;
    font-size: 14px; font-weight: 600;
    transition: all 0.2s;
}
.btn-outline:hover { background: rgba(232,201,122,0.1); }
.btn-gold {
    padding: 10px 24px;
    background: var(--gold);
    border-radius: 10px;
    color: #111;
    text-decoration: none;
    font-size: 14px; font-weight: 700;
    transition: all 0.2s;
}
.btn-gold:hover { background: #f5dfa0; transform: translateY(-1px); }

/* HERO */
.hero {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 60px 60px;
    gap: 40px;
}
.hero-text { flex: 1; max-width: 500px; }
.hero-badge {
    display: inline-flex; align-items: center; gap: 8px;
    background: rgba(232,201,122,0.1);
    border: 1px solid rgba(232,201,122,0.3);
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 12px; color: var(--gold);
    margin-bottom: 24px;
}
.hero-title {
    font-size: 52px; font-weight: 900;
    line-height: 1.1; margin-bottom: 20px;
}
.hero-title .colored { color: var(--gold); }
.hero-sub {
    font-size: 16px; color: var(--muted);
    line-height: 1.7; margin-bottom: 36px;
}
.hero-btns { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 40px; }
.btn-hero-gold {
    display: flex; align-items: center; gap: 10px;
    padding: 16px 32px;
    background: var(--gold);
    border-radius: 14px;
    color: #111; font-size: 15px;
    font-weight: 700; text-decoration: none;
    transition: all 0.2s;
    box-shadow: 0 8px 24px rgba(232,201,122,0.3);
}
.btn-hero-gold:hover { transform: translateY(-2px); background: #f5dfa0; }
.btn-hero-outline {
    display: flex; align-items: center; gap: 10px;
    padding: 16px 32px;
    border: 1.5px solid var(--gold);
    border-radius: 14px;
    color: var(--gold); font-size: 15px;
    font-weight: 700; text-decoration: none;
    transition: all 0.2s;
}
.btn-hero-outline:hover { background: rgba(232,201,122,0.1); }

/* FEATURES */
.features { display: flex; gap: 20px; flex-wrap: wrap; }
.feature { display: flex; align-items: center; gap: 12px; }
.feature-icon {
    width: 44px; height: 44px;
    background: rgba(232,201,122,0.1);
    border-radius: 12px;
    display: flex; align-items: center;
    justify-content: center; font-size: 20px;
}
.feature-text strong { display: block; font-size: 13px; color: white; margin-bottom: 2px; }
.feature-text span { font-size: 11px; color: var(--muted); }

/* CARTE 3D */
.hero-card { flex: 1; display: flex; justify-content: center; align-items: center; }
.card-scene {
    perspective: 1000px;
    width: 400px; height: 250px;
    cursor: pointer;
}
.card-flip {
    width: 100%; height: 100%;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.8s cubic-bezier(0.4,0,0.2,1);
    animation: float 4s ease-in-out infinite;
}
@keyframes float {
    0%, 100% { transform: translateY(0) rotateY(0); }
    50% { transform: translateY(-12px) rotateY(5deg); }
}
.card-scene.flipped .card-flip {
    animation: none;
    transform: rotateY(180deg);
}
.card-face {
    position: absolute;
    width: 100%; height: 100%;
    border-radius: 20px;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    overflow: hidden;
}
.card-front {
    background: linear-gradient(135deg, #1a3a6b, #0d1f3c, #051428);
    box-shadow: 0 30px 80px rgba(232,201,122,0.3), 0 15px 40px rgba(0,0,0,0.6);
    padding: 28px;
    display: flex; flex-direction: column;
}
.card-front::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 220px; height: 220px;
    border-radius: 50%;
    background: rgba(255,255,255,0.04);
}
.card-back {
    background: linear-gradient(135deg, #051428, #0d1f3c, #1a3a6b);
    box-shadow: 0 30px 80px rgba(232,201,122,0.3);
    transform: rotateY(180deg);
    display: flex; flex-direction: column;
}
.card-row1 { display: flex; justify-content: space-between; align-items: center; }
.bank-logo { display: flex; align-items: center; gap: 8px; }
.bank-logo .logo-icon {
    width: 36px; height: 36px;
    background: var(--gold);
    border-radius: 8px;
    display: flex; align-items: center;
    justify-content: center; font-size: 16px;
}
.bank-logo .bank-name { font-size: 14px; font-weight: 700; color: white; letter-spacing: 1px; }
.card-network { font-size: 26px; font-weight: 900; color: white; font-style: italic; letter-spacing: 2px; }
.chip-row { display: flex; align-items: center; gap: 8px; margin-top: 12px; }
.chip {
    width: 46px; height: 34px;
    background: linear-gradient(135deg, #E8C97A, #c8a84b);
    border-radius: 6px; position: relative;
    box-shadow: 0 2px 6px rgba(0,0,0,0.4);
}
.chip::before { content: ''; position: absolute; top: 45%; left: 0; right: 0; height: 1px; background: rgba(0,0,0,0.25); }
.chip::after { content: ''; position: absolute; top: 20%; left: 48%; bottom: 20%; width: 1px; background: rgba(0,0,0,0.25); }
.chip-inner { position: absolute; top: 18%; left: 18%; right: 18%; bottom: 18%; border: 1px solid rgba(0,0,0,0.2); border-radius: 3px; }
.card-number { font-size: 18px; letter-spacing: 3px; color: white; font-weight: 300; margin-top: auto; margin-bottom: 10px; }
.card-bottom { display: flex; justify-content: space-between; align-items: flex-end; }
.card-info label { font-size: 8px; color: rgba(255,255,255,0.4); letter-spacing: 1px; display: block; text-transform: uppercase; margin-bottom: 2px; }
.card-info span { font-size: 12px; color: white; font-weight: 500; }
.mag-strip { height: 44px; background: #0a0a0a; margin-top: 28px; }
.sig-row { display: flex; align-items: center; gap: 10px; padding: 12px 22px; }
.sig-band { flex: 1; height: 34px; background: white; border-radius: 4px; display: flex; align-items: center; padding: 0 8px; }
.sig-band span { font-size: 9px; color: #aaa; font-style: italic; }
.cvv-box { width: 54px; height: 34px; background: white; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; color: #111; letter-spacing: 2px; }
.card-back-text { font-size: 8px; color: rgba(255,255,255,0.25); text-align: center; padding: 0 22px; line-height: 1.6; }
.card-back-visa { font-size: 18px; font-weight: 900; font-style: italic; color: rgba(255,255,255,0.3); text-align: right; padding: 0 22px; margin-top: auto; padding-bottom: 14px; }
.flip-hint { text-align: center; color: var(--muted); font-size: 12px; margin-top: 14px; }

/* STATS */
.stats-bar {
    display: flex;
    justify-content: center; gap: 48px;
    padding: 28px 60px;
    border-top: 1px solid rgba(232,201,122,0.1);
    flex-wrap: wrap;
}
.stat { text-align: center; }
.stat-value { font-size: 28px; font-weight: 800; color: var(--gold); }
.stat-label { font-size: 12px; color: var(--muted); margin-top: 4px; }

/* RTL support */
[dir="rtl"] .hero { flex-direction: row-reverse; }
[dir="rtl"] .hero-text { text-align: right; }
[dir="rtl"] .features { justify-content: flex-end; }
[dir="rtl"] .hero-btns { flex-direction: row-reverse; }

@media(max-width:900px) {
    .hero { flex-direction: column !important; padding: 40px 24px; }
    nav { padding: 16px 24px; }
    .hero-title { font-size: 36px; }
    .card-scene { width: 320px; height: 200px; }
    .stats-bar { gap: 28px; padding: 24px; }
    .nav-btns { gap: 8px; }
    .lang-btn { padding: 4px 8px; font-size: 11px; }
}
</style>
</head>
<body>

<!-- NAV -->
<nav>
    <div class="nav-logo">
        <div class="icon">🏛️</div>
        <span>NeoBank</span>
    </div>
    <div class="nav-btns">
        <div class="lang-selector">
            <button class="lang-btn active" onclick="setLang('fr')">🇫🇷 FR</button>
            <button class="lang-btn" onclick="setLang('ar')">🇲🇦 AR</button>
            <button class="lang-btn" onclick="setLang('en')">🇬🇧 EN</button>
        </div>
        <a href="login.php" class="btn-outline" id="btn-login">Se connecter</a>
        <a href="register.php" class="btn-gold" id="btn-register">Créer un compte</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-text">
        <div class="hero-badge" id="hero-badge">🔒 Banque 100% sécurisée</div>
        <h1 class="hero-title">
            <span class="hero-title-part" id="title1">Votre banque</span><br>
            <span class="hero-title-part colored" id="title2">digitale</span><br>
            <span class="hero-title-part" id="title3">au Maroc</span>
        </h1>
        <p class="hero-sub" id="hero-sub">
            Gérez vos finances, effectuez des virements, payez vos factures
            et rechargez votre mobile — tout en un seul endroit, sécurisé
            et disponible 24h/24.
        </p>
        <div class="hero-btns">
            <a href="register.php" class="btn-hero-gold" id="hero-btn-create">
                👤 Créer un compte
            </a>
            <a href="login.php" class="btn-hero-outline" id="hero-btn-login">
                🔑 Se connecter
            </a>
        </div>
        <div class="features">
            <div class="feature">
                <div class="feature-icon">🔐</div>
                <div class="feature-text">
                    <strong id="feat1title">Sécurité avancée</strong>
                    <span id="feat1sub">Chiffrement 256-bit</span>
                </div>
            </div>
            <div class="feature">
                <div class="feature-icon">⚡</div>
                <div class="feature-text">
                    <strong id="feat2title">Instantané</strong>
                    <span id="feat2sub">Virements en temps réel</span>
                </div>
            </div>
            <div class="feature">
                <div class="feature-icon">💳</div>
                <div class="feature-text">
                    <strong id="feat3title">Carte VISA</strong>
                    <span id="feat3sub">Virtuelle incluse</span>
                </div>
            </div>
        </div>
    </div>

    <!-- CARTE 3D -->
    <div class="hero-card">
        <div>
            <div class="card-scene" id="cardScene"
                onclick="this.classList.toggle('flipped')">
                <div class="card-flip">
                    <div class="card-face card-front">
                        <div class="card-row1">
                            <div class="bank-logo">
                                <div class="logo-icon">🏛️</div>
                                <span class="bank-name">NeoBank</span>
                            </div>
                            <div class="card-network">VISA</div>
                        </div>
                        <div class="chip-row">
                            <div class="chip"><div class="chip-inner"></div></div>
                            <span style="color:rgba(255,255,255,0.4);font-size:18px;">📶</span>
                        </div>
                        <div class="card-number">•••• •••• •••• 7842</div>
                        <div class="card-bottom">
                            <div class="card-info">
                                <label>Titulaire</label>
                                <span>VOTRE NOM</span>
                            </div>
                            <div class="card-info">
                                <label>Expire</label>
                                <span>03/28</span>
                            </div>
                            <div class="card-info">
                                <label>Type</label>
                                <span>COURANT</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-face card-back">
                        <div class="mag-strip"></div>
                        <div class="sig-row">
                            <div class="sig-band">
                                <span>Authorized Signature — Not Valid Unless Signed</span>
                            </div>
                            <div class="cvv-box">374</div>
                        </div>
                        <p class="card-back-text">
                            Cette carte est la propriété exclusive de NeoBank S.A.
                            En cas de perte ou de vol, appelez le +212 5XX-XXXXXX
                        </p>
                        <div class="card-back-visa">VISA</div>
                    </div>
                </div>
            </div>
            <p class="flip-hint" id="flip-hint">🖱️ Cliquez sur la carte pour la retourner</p>
        </div>
    </div>
</section>

<!-- STATS -->
<div class="stats-bar">
    <div class="stat">
        <div class="stat-value">10K+</div>
        <div class="stat-label" id="stat1">Clients actifs</div>
    </div>
    <div class="stat">
        <div class="stat-value">99.9%</div>
        <div class="stat-label" id="stat2">Disponibilité</div>
    </div>
    <div class="stat">
        <div class="stat-value">256-bit</div>
        <div class="stat-label" id="stat3">Chiffrement</div>
    </div>
    <div class="stat">
        <div class="stat-value">24/7</div>
        <div class="stat-label" id="stat4">Support client</div>
    </div>
</div>

<script>
const translations = {
    fr: {
        badge: '🔒 Banque 100% sécurisée',
        title1: 'Votre banque', title2: 'digitale', title3: 'au Maroc',
        sub: 'Gérez vos finances, effectuez des virements, payez vos factures et rechargez votre mobile — tout en un seul endroit, sécurisé et disponible 24h/24.',
        btnCreate: '👤 Créer un compte', btnLogin: '🔑 Se connecter',
        btnLoginNav: 'Se connecter', btnRegisterNav: 'Créer un compte',
        feat1t: 'Sécurité avancée', feat1s: 'Chiffrement 256-bit',
        feat2t: 'Instantané', feat2s: 'Virements en temps réel',
        feat3t: 'Carte VISA', feat3s: 'Virtuelle incluse',
        flip: '🖱️ Cliquez sur la carte pour la retourner',
        s1: 'Clients actifs', s2: 'Disponibilité',
        s3: 'Chiffrement', s4: 'Support client', dir: 'ltr'
    },
    ar: {
        badge: '🔒 بنك آمن 100%',
        title1: 'بنكك', title2: 'الرقمي', title3: 'في المغرب',
        sub: 'أدر أموالك، أجرِ التحويلات، ادفع فواتيرك واشحن هاتفك — كل ذلك في مكان واحد، آمن ومتاح على مدار الساعة.',
        btnCreate: '👤 إنشاء حساب', btnLogin: '🔑 تسجيل الدخول',
        btnLoginNav: 'تسجيل الدخول', btnRegisterNav: 'إنشاء حساب',
        feat1t: 'أمان متقدم', feat1s: 'تشفير 256 بت',
        feat2t: 'فوري', feat2s: 'تحويلات فورية',
        feat3t: 'بطاقة VISA', feat3s: 'افتراضية مجانية',
        flip: '🖱️ انقر على البطاقة لقلبها',
        s1: 'عميل نشط', s2: 'التوفر',
        s3: 'التشفير', s4: 'دعم العملاء', dir: 'rtl'
    },
    en: {
        badge: '🔒 100% Secure Bank',
        title1: 'Your digital', title2: 'bank', title3: 'in Morocco',
        sub: 'Manage your finances, make transfers, pay your bills and recharge your mobile — all in one place, secure and available 24/7.',
        btnCreate: '👤 Create account', btnLogin: '🔑 Sign in',
        btnLoginNav: 'Sign in', btnRegisterNav: 'Create account',
        feat1t: 'Advanced security', feat1s: '256-bit encryption',
        feat2t: 'Instant', feat2s: 'Real-time transfers',
        feat3t: 'VISA Card', feat3s: 'Virtual included',
        flip: '🖱️ Click the card to flip it',
        s1: 'Active clients', s2: 'Availability',
        s3: 'Encryption', s4: 'Customer support', dir: 'ltr'
    }
};

function setLang(lang) {
    const t = translations[lang];
    document.documentElement.setAttribute('dir', t.dir);
    document.documentElement.setAttribute('lang', lang);
    document.getElementById('btn-login').textContent     = t.btnLoginNav;
    document.getElementById('btn-register').textContent  = t.btnRegisterNav;
    document.getElementById('hero-badge').textContent    = t.badge;
    document.getElementById('title1').textContent        = t.title1;
    document.getElementById('title2').textContent        = t.title2;
    document.getElementById('title3').textContent        = t.title3;
    document.getElementById('hero-sub').textContent      = t.sub;
    document.getElementById('hero-btn-create').textContent = t.btnCreate;
    document.getElementById('hero-btn-login').textContent  = t.btnLogin;
    document.getElementById('feat1title').textContent    = t.feat1t;
    document.getElementById('feat1sub').textContent      = t.feat1s;
    document.getElementById('feat2title').textContent    = t.feat2t;
    document.getElementById('feat2sub').textContent      = t.feat2s;
    document.getElementById('feat3title').textContent    = t.feat3t;
    document.getElementById('feat3sub').textContent      = t.feat3s;
    document.getElementById('flip-hint').textContent     = t.flip;
    document.getElementById('stat1').textContent         = t.s1;
    document.getElementById('stat2').textContent         = t.s2;
    document.getElementById('stat3').textContent         = t.s3;
    document.getElementById('stat4').textContent         = t.s4;
    document.querySelectorAll('.lang-btn').forEach(b => b.classList.remove('active'));
    document.querySelector(`[onclick="setLang('${lang}')"]`).classList.add('active');
    localStorage.setItem('lang', lang);
}

window.onload = () => {
    const saved = localStorage.getItem('lang') || 'fr';
    setLang(saved);
};
</script>
</body>
</html>
