<?php
session_start();
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Banking — Connexion</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --gold: #C9A84C;
            --gold-light: #E8C97A;
            --dark: #0f172a;
            --dark-2: #1e293b;
            --dark-3: #273044;
            --text: #F1f5f9;
            --text-muted: #94a3b8;
            --error: #E05C5C;
            
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--dark);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            overflow: hidden;
        }

        /* LEFT PANEL */
        .left-panel {
            width: 55%;
            background: var(--dark-2);
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            top: -200px; left: -200px;
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(201,168,76,0.12) 0%, transparent 70%);
            border-radius: 50%;
        }

        .left-panel::after {
            content: '';
            position: absolute;
            bottom: -150px; right: -150px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(201,168,76,0.08) 0%, transparent 70%);
            border-radius: 50%;
        }

        .bank-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 80px;
            position: relative; z-index: 1;
        }

        .logo-icon {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }

        .logo-name {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            letter-spacing: 1px;
        }

        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            line-height: 1.2;
            margin-bottom: 24px;
            position: relative; z-index: 1;
        }

        .hero-title span {
            color: var(--gold);
        }

        .hero-subtitle {
            font-size: 16px;
            color: var(--text-muted);
            line-height: 1.7;
            max-width: 420px;
            margin-bottom: 60px;
            position: relative; z-index: 1;
        }

        .features {
            display: flex;
            flex-direction: column;
            gap: 20px;
            position: relative; z-index: 1;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 14px;
            color: var(--text-muted);
        }

        .feature-dot {
            width: 8px; height: 8px;
            background: var(--gold);
            border-radius: 50%;
            flex-shrink: 0;
        }

        /* RIGHT PANEL */
        .right-panel {
            width: 45%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 50px;
            position: relative;
        }

        .login-box {
            width: 100%;
            max-width: 400px;
        }

        .login-title {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            margin-bottom: 8px;
        }

        .login-subtitle {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 48px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 10px;
        }

        input {
            width: 100%;
            background: var(--dark-3);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            padding: 14px 18px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            transition: all 0.3s;
            outline: none;
        }

        input:focus {
            border-color: var(--gold);
            background: rgba(201,168,76,0.05);
            box-shadow: 0 0 0 3px rgba(201,168,76,0.1);
        }

        input::placeholder { color: var(--text-muted); }

        .forgot {
            display: flex;
            justify-content: flex-end;
            margin-top: 8px;
        }

        .forgot a {
            font-size: 12px;
            color: var(--gold);
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.2s;
        }

        .forgot a:hover { opacity: 1; }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            border: none;
            border-radius: 10px;
            color: var(--dark);
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 32px;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(201,168,76,0.35);
        }

        .btn-login:active { transform: translateY(0); }

        .error-msg {
            background: rgba(224,92,92,0.12);
            border: 1px solid rgba(224,92,92,0.3);
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 13px;
            color: var(--error);
            margin-bottom: 24px;
            display: <?= $error ? 'block' : 'none' ?>;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 28px 0;
            color: var(--text-muted);
            font-size: 12px;
        }

        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255,255,255,0.08);
        }

        .register-link {
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
        }

        .register-link a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 500;
        }

        /* Decorative card preview */
        .card-preview {
            position: absolute;
            top: 40px; right: 40px;
            width: 120px; height: 75px;
            background: linear-gradient(135deg, var(--dark-3), var(--dark-2));
            border: 1px solid rgba(201,168,76,0.2);
            border-radius: 10px;
            padding: 10px 12px;
            opacity: 0.4;
        }

        .card-preview-dot {
            width: 20px; height: 20px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            border-radius: 50%;
            margin-bottom: 8px;
            opacity: 0.6;
        }

        .card-preview-line {
            height: 3px;
            border-radius: 2px;
            background: rgba(255,255,255,0.1);
            margin-bottom: 5px;
        }

        .card-preview-line.short { width: 60%; }
    </style>
</head>
<body>

<div class="left-panel">
    <div class="bank-logo">
        <div class="logo-icon">🏦</div>
        <span class="logo-name">NeoBank</span>
    </div>

    <h1 class="hero-title">
        Votre banque,<br>
        <span>partout</span> avec vous.
    </h1>

    <p class="hero-subtitle">
        Gérez vos comptes, effectuez des virements et consultez votre historique en toute sécurité, depuis n'importe où.
    </p>

    <div class="features">
        <div class="feature"><div class="feature-dot"></div> Consultation du solde en temps réel</div>
        <div class="feature"><div class="feature-dot"></div> Virements instantanés sécurisés</div>
        <div class="feature"><div class="feature-dot"></div> Historique complet des transactions</div>
        <div class="feature"><div class="feature-dot"></div> Notifications et alertes personnalisées</div>
    </div>
</div>

<div class="right-panel">
    <div class="card-preview">
        <div class="card-preview-dot"></div>
        <div class="card-preview-line"></div>
        <div class="card-preview-line short"></div>
    </div>

    <div class="login-box">
        <h2 class="login-title">Bienvenue</h2>
        <p class="login-subtitle">Connectez-vous à votre espace bancaire</p>

        <div class="error-msg"><?= htmlspecialchars($error) ?></div>

        <form method="POST" action="login_process.php">
            <div class="form-group">
               <label>Email ou numéro de téléphone</label>
<input type="text" name="login" placeholder="email.com ou numéro de téléphone " required autofocus>
            </div>

            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" placeholder="••••••••" required>
                <div class="forgot"><a href="#">Mot de passe oublié ?</a></div>
            </div>

            <button type="submit" class="btn-login">Se connecter</button>
        </form>

        <div class="divider">ou</div>

        <div class="register-link">
            Pas encore de compte ? <a href="register.php">Créer un compte</a>
        </div>
    </div>
</div>

</body>
</html>
