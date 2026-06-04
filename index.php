<?php
session_start();

$isConnected = isset($_SESSION['user']);
$role = $_SESSION['user']['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Logiciel d'evaluation des Risques</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #f1f5f9;
            color: #0c4681;
        }

        .navbar {
            position: sticky;
            top: 0;
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
            color: white;
            padding: 12px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar h2 {
            margin: 0;
            padding: 0;
            font-size: 20px;
        }

        .navbar a {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: white;
            margin-left: 20px;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .navbar a:hover {
            color: #93c5fd;
        }

        .login-link {
            background: white;
            color: #1e3a8a !important;
            padding: 9px 16px;
            border-radius: 8px;
            font-weight: 700;
        }

        .login-link:hover {
            background: #dbeafe;
            color: #1e3a8a !important;
        }

        .hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 40px;
            margin: 20px;
            border-radius: 20px;
            background: linear-gradient(135deg, rgb(170, 186, 238), #ffffff);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .hero-text {
            max-width: 50%;
        }

        .hero-text h1 {
            font-size: 32px;
            margin-bottom: 15px;
            text-align: left;
        }

        .hero-text p {
            color: #555;
            margin-bottom: 20px;
        }

        .buttons button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: white;
        }

        .btn-primary:hover {
            transform: scale(1.05);
        }

        .btn-secondary {
            background: white;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
        }

        .hero img {
            width: 350px;
            animation: float 3s infinite ease-in-out;
        }

        .ph2 {
            text-align: center;
            color: #666;
            margin-top: 0;
        }

        @keyframes float {
            0% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
            100% { transform: translateY(0); }
        }

        .title {
            text-align: center;
            font-size: 22px;
            margin-top: 20px;
            margin-bottom: 4px;
        }

        .features {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 30px;
            flex-wrap: wrap;
        }

        .feature {
            width: 260px;
            display: flex;
            align-items: center;
            gap: 15px;
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: 0.3s;
        }

        .feature:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .feature i {
            font-size: 35px;
            background: linear-gradient(135deg, #2563eb, #60a5fa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature:nth-child(2) i {
            background: linear-gradient(135deg, #2563eb, #22c55e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature:nth-child(3) i {
            background: linear-gradient(135deg, #7c3aed, #ec4899);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature h3 {
            margin: 0;
            font-size: 16px;
        }

        .feature p {
            margin: 5px 0 0;
            font-size: 13px;
            color: #555;
        }

        footer {
            margin-top: 0;
            padding: 0;
            text-align: center;
            font-size: 13px;
            color: #666;
        }

        @media (max-width: 768px) {
            .hero {
                flex-direction: column;
                text-align: center;
            }

            .hero-text {
                max-width: 100%;
            }

            .hero-text h1 {
                text-align: center;
            }

            .hero img {
                margin-top: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="navbar">
        <h2>Logiciel d'evaluation de Risque</h2>

        <div>
            <?php if($isConnected): ?>
                <?php if($role === 'Administrateur'): ?>
                    <a href="admin/index.php"><i class="fas fa-gauge-high" aria-hidden="true"></i> Administration</a>
                <?php endif; ?>
                

                <?php if(in_array($role, ['Controleur', 'Lecteur'])): ?>
                    <a href="tableau_de_bord.php"><i class="fas fa-chart-pie" aria-hidden="true"></i> Tableau de bord</a>
                    <a href="rapports.php"><i class="fas fa-file-lines" aria-hidden="true"></i> Rapports</a>
                <?php endif; ?>

                <a href="logout.php" class="login-link"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Déconnexion</a>
            <?php else: ?>
                <a href="login.php" class="login-link"><i class="fas fa-right-to-bracket" aria-hidden="true"></i> Connexion</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero">
        <div class="hero-text">
            <h1>Bienvenue dans votre logiciel d'evaluation des risques financiers</h1>
            <p>Un outil simple et professionnel pour identifier, analyser et surveiller les risques financiers de votre organisation.</p>

            <div class="buttons">
                <?php if($isConnected): ?>
                    <?php if($role === 'Administrateur'): ?>
                        <button class="btn-primary" onclick="window.location.href='admin/index.php'"><i class="fas fa-gauge-high" aria-hidden="true"></i> Espace administration</button>
                        <button class="btn-secondary" onclick="window.location.href='logout.php'"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Déconnexion</button>
                    <?php elseif($role === 'Controleur'): ?>
                        <button class="btn-primary" onclick="window.location.href='evaluation.php'"><i class="fas fa-play" aria-hidden="true"></i> Commencer une evaluation</button>
                        <button class="btn-secondary" onclick="window.location.href='rapports.php'"><i class="fas fa-file-lines" aria-hidden="true"></i> Voir les rapports</button>
                    <?php elseif($role === 'Lecteur'): ?>
                        <button class="btn-primary" onclick="window.location.href='tableau_de_bord.php'"><i class="fas fa-chart-pie" aria-hidden="true"></i> Tableau de bord</button>
                        <button class="btn-secondary" onclick="window.location.href='rapports.php'"><i class="fas fa-file-lines" aria-hidden="true"></i> Voir les rapports</button>
                    <?php else: ?>
                        <button class="btn-primary" onclick="window.location.href='logout.php'"><i class="fas fa-user-gear" aria-hidden="true"></i> Changer de compte</button>
                    <?php endif; ?>
                <?php else: ?>
                    <button class="btn-primary" onclick="window.location.href='login.php'"><i class="fas fa-right-to-bracket" aria-hidden="true"></i> Se connecter</button>
                <?php endif; ?>
            </div>
        </div>

        <img src="images/accueil2.png" alt="image logiciel">
    </div>

    <h3 class="title">Fonctionnalites principales</h3>
    <p class="ph2">Tout ce dont vous avez besoin pour une bonne gestion des risques financiers</p>

    <div class="features">
        <div class="feature">
            <i class="fas fa-chart-line"></i>
            <div>
                <h3>Evaluation des risques</h3>
                <p>Evaluer les risques, obtenir un score et des recommandations.</p>
            </div>
        </div>

        <div class="feature">
            <i class="fas fa-chart-pie"></i>
            <div>
                <h3>Tableau de bord</h3>
                <p>Visualisez les statistiques et niveaux de risque.</p>
            </div>
        </div>

        <div class="feature">
            <i class="fas fa-file-alt"></i>
            <div>
                <h3>Rapports</h3>
                <p>Generez un rapport complet en un clic.</p>
            </div>
        </div>
    </div>

    <footer>
        &copy; 2026 Logiciel d'evaluation de Risque
    </footer>
</body>

</html>
