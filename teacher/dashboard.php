<?php
require_once '../config.php';

// Vérifier que l'utilisateur est enseignant ou admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'enseignant' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../auth/login.php');
    exit;
}

// Statistiques
$stmt = $pdo->query("SELECT COUNT(*) as total FROM questions");
$totalQuestions = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'user'");
$totalEleves = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM qcms");
$totalQcms = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tentatives_qcm");
$totalTentatives = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM examens_sessions WHERE status = 'invalidated' OR suspicion_score > 50");
$sessionsSuspectes = $stmt->fetch()['total'];

$dernieresQuestions = $pdo->query("
    SELECT q.*, u.prenom, u.nom 
    FROM questions q 
    LEFT JOIN utilisateurs u ON q.auteur_id = u.id 
    ORDER BY q.id DESC 
    LIMIT 5
")->fetchAll();

$statsCategories = $pdo->query("
    SELECT categorie, COUNT(*) as total 
    FROM questions 
    WHERE categorie IS NOT NULL 
    GROUP BY categorie 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Enseignant</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; min-height: 100vh; }
        
        body::before {
            content: '';
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 0% 0%, rgba(182,70,95,0.15), transparent 40%),
                        radial-gradient(circle at 100% 100%, rgba(155,58,80,0.08), transparent 40%);
            z-index: -2; animation: gradientShift 10s ease infinite;
        }
        
        @keyframes gradientShift { 0%,100% { opacity: 1; } 50% { opacity: 0.7; } }
        
        .navbar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            padding: 1rem 0; background: rgba(10,10,10,0.8);
            backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 0 2rem; }
        .nav-content { display: flex; justify-content: space-between; align-items: center; }
        
        .logo { display: flex; align-items: center; gap: 0.5rem; text-decoration: none; }
        .logo-icon { width: 36px; height: 36px; background: linear-gradient(135deg, #b6465f, #9a3a50); border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .logo-icon span { color: white; font-weight: 800; font-size: 1.2rem; }
        .logo-text { font-size: 1.3rem; font-weight: 700; color: white; }
        
        .nav-links { display: flex; align-items: center; gap: 2rem; }
        .nav-links a { text-decoration: none; color: #a1a1aa; font-weight: 500; transition: color 0.2s; }
        .nav-links a:hover, .nav-links a.active { color: #b6465f; }
        .btn-nav { background: linear-gradient(135deg, #b6465f, #9a3a50); color: white !important; padding: 0.5rem 1.2rem; border-radius: 40px; }
        
        .main-wrapper { min-height: 100vh; padding: 6rem 2rem 4rem; }
        
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .page-header { margin-bottom: 2rem; animation: fadeInUp 0.6s ease; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; margin-bottom: 0.5rem; background: linear-gradient(135deg, #ffffff, #b6465f); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .page-header p { color: #a1a1aa; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        
        .stat-card {
            background: rgba(20,20,30,0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(182,70,95,0.2); border-radius: 24px;
            padding: 1.5rem; transition: all 0.3s;
            animation: fadeInUp 0.6s ease both;
            cursor: pointer;
        }
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.15s; }
        .stat-card:nth-child(3) { animation-delay: 0.2s; }
        .stat-card:nth-child(4) { animation-delay: 0.25s; }
        
        .stat-card:hover { transform: translateY(-5px); border-color: rgba(182,70,95,0.4); background: rgba(20,20,30,0.8); }
        .stat-icon { width: 48px; height: 48px; background: rgba(182,70,95,0.15); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; }
        .stat-icon i { font-size: 1.5rem; color: #b6465f; }
        .stat-value { font-size: 2rem; font-weight: 800; color: #b6465f; }
        .stat-label { color: #a1a1aa; font-size: 0.85rem; margin-top: 0.25rem; }
        .stat-trend { font-size: 0.7rem; margin-top: 0.5rem; color: #34d399; }
        
        .charts-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
        
        .chart-card {
            background: rgba(20,20,30,0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(182,70,95,0.2); border-radius: 24px;
            padding: 1.5rem; transition: all 0.3s;
            animation: fadeInUp 0.6s ease 0.3s both;
        }
        .chart-card:hover { border-color: rgba(182,70,95,0.4); }
        .chart-card h3 { font-size: 1rem; font-weight: 600; margin-bottom: 1rem; color: white; display: flex; align-items: center; gap: 0.5rem; }
        .chart-card h3 i { color: #b6465f; }
        
        .table-card {
            background: rgba(20,20,30,0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(182,70,95,0.2); border-radius: 24px;
            overflow: hidden; margin-bottom: 1.5rem;
            animation: fadeInUp 0.6s ease 0.35s both;
        }
        .table-header { padding: 1rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        .table-header h3 { font-size: 1rem; font-weight: 600; color: white; display: flex; align-items: center; gap: 0.5rem; }
        .table-header h3 i { color: #b6465f; }
        
        .btn-link { color: #b6465f; text-decoration: none; font-size: 0.8rem; transition: all 0.3s; }
        .btn-link:hover { text-decoration: underline; color: #d45a70; }
        
        .btn-primary {
            background: linear-gradient(135deg, #b6465f, #9a3a50); color: white;
            padding: 0.6rem 1.2rem; border-radius: 40px; text-decoration: none;
            font-size: 0.85rem; font-weight: 500; transition: all 0.3s;
            display: inline-flex; align-items: center; gap: 0.5rem; border: none; cursor: pointer;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(182,70,95,0.4); }
        
        table { width: 100%; }
        th, td { padding: 1rem 1.5rem; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05); }
        th { color: #a1a1aa; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; background: rgba(0,0,0,0.2); }
        tr:hover td { background: rgba(182,70,95,0.05); }
        
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 50px; font-size: 0.7rem; font-weight: 500; }
        .badge-info { background: rgba(182,70,95,0.2); color: #b6465f; }
        .badge-purple { background: rgba(139,92,246,0.2); color: #a78bfa; }
        
        .quick-actions { display: flex; gap: 1rem; justify-content: center; margin-top: 1rem; flex-wrap: wrap; }
        
        footer { text-align: center; padding: 2rem; border-top: 1px solid rgba(255,255,255,0.05); color: #71717a; font-size: 0.75rem; margin-top: 2rem; }
        
        @media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .charts-grid { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .container { padding: 0 1rem; } .nav-links { display: none; } .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="nav-content">
            <a href="dashboard.php" class="logo">
                <div class="logo-icon"><span>Q</span></div>
                <span class="logo-text">LETI QCM Enseignant</span>
            </a>
            <div class="nav-links">
                <a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="questions.php"><i class="fas fa-database"></i> Banque</a>
                <a href="qcm_builder.php"><i class="fas fa-plus-circle"></i> Créer QCM</a>
                <a href="analytics.php"><i class="fas fa-chart-bar"></i> Analyses</a>
                <a href="../auth/logout.php" class="btn-nav"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</nav>

<div class="main-wrapper">
    <div class="container">
        
        <div class="page-header">
            <h1><i class="fas fa-chalkboard-user"></i> Tableau de bord enseignant</h1>
            <p>Bienvenue, <?php echo htmlspecialchars($_SESSION['user_prenom']); ?> ! Voici un aperçu de votre activité.</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card" onclick="window.location='questions.php'">
                <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
                <div class="stat-value"><?php echo $totalQuestions; ?></div>
                <div class="stat-label"><i class="fas fa-database"></i> Questions dans la banque</div>
                <div class="stat-trend"><i class="fas fa-arrow-up"></i> +12 ce mois</div>
            </div>
            <div class="stat-card" onclick="window.location='analytics.php'">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo $totalEleves; ?></div>
                <div class="stat-label"><i class="fas fa-user-graduate"></i> Élèves inscrits</div>
                <div class="stat-trend"><i class="fas fa-arrow-up"></i> +5 cette semaine</div>
            </div>
            <div class="stat-card" onclick="window.location='qcm_builder.php'">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-value"><?php echo $totalQcms; ?></div>
                <div class="stat-label"><i class="fas fa-tasks"></i> QCM créés</div>
                <div class="stat-trend"><i class="fas fa-chart-line"></i> En progression</div>
            </div>
            <div class="stat-card" onclick="window.location='analytics.php'">
                <div class="stat-icon"><i class="fas fa-chart-simple"></i></div>
                <div class="stat-value"><?php echo $totalTentatives; ?></div>
                <div class="stat-label"><i class="fas fa-hourglass-half"></i> Tentatives</div>
                <div class="stat-trend"><i class="fas fa-chart-line"></i> +8 cette semaine</div>
            </div>
        </div>

        <!-- Graphiques -->
        <div class="charts-grid">
            <div class="chart-card">
                <h3><i class="fas fa-chart-line"></i> Évolution des sessions</h3>
                <canvas id="sessionsChart" height="200"></canvas>
            </div>
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie"></i> Répartition par catégorie</h3>
                <canvas id="themesChart" height="200"></canvas>
            </div>
        </div>

        <!-- Dernières questions -->
        <div class="table-card">
            <div class="table-header">
                <h3><i class="fas fa-plus-circle"></i> Dernières questions ajoutées</h3>
                <a href="questions.php" class="btn-link"><i class="fas fa-arrow-right"></i> Voir toutes</a>
            </div>
            <table>
                <thead>
                    <tr><th><i class="fas fa-question"></i> Question</th><th><i class="fas fa-tag"></i> Catégorie</th><th><i class="fas fa-user"></i> Auteur</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($dernieresQuestions)): ?>
                        <tr><td colspan="3" style="text-align: center; padding: 2rem;"><i class="fas fa-inbox"></i> Aucune question pour le moment</td></tr>
                    <?php else: ?>
                        <?php foreach ($dernieresQuestions as $q): ?>
                        <tr>
                            <td><i class="fas fa-question-circle"></i> <?php echo htmlspecialchars(substr($q['question'], 0, 60)) . (strlen($q['question']) > 60 ? '...' : ''); ?></td>
                            <td><span class="badge badge-info"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($q['categorie'] ?? 'Non classé'); ?></span></td>
                            <td><i class="fas fa-user"></i> <?php echo htmlspecialchars(($q['prenom'] ?? 'Admin') . ' ' . ($q['nom'] ?? '')); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Actions rapides -->
        <div class="quick-actions">
            <a href="questions.php" class="btn-primary"><i class="fas fa-plus-circle"></i> Nouvelle question</a>
            <a href="qcm_builder.php" class="btn-primary"><i class="fas fa-file-alt"></i> Nouveau QCM</a>
            <a href="import_questions.php" class="btn-primary"><i class="fas fa-upload"></i> Import CSV</a>
            <a href="analytics.php" class="btn-primary"><i class="fas fa-chart-line"></i> Voir les analyses</a>
        </div>

    </div>
</div>

<footer>
    <div class="container">
        <p><i class="far fa-copyright"></i> 2026 LETI QCM - Espace Enseignant</p>
    </div>
</footer>

<script>
    const ctx1 = document.getElementById('sessionsChart').getContext('2d');
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: ['Sept', 'Oct', 'Nov', 'Déc', 'Jan', 'Fév'],
            datasets: [{
                label: 'Sessions',
                data: [12, 19, 15, 25, 22, <?php echo $totalTentatives ?: 18; ?>],
                borderColor: '#b6465f',
                backgroundColor: 'rgba(182,70,95,0.05)',
                tension: 0.4, fill: true,
                pointBackgroundColor: '#b6465f', pointBorderColor: 'white', pointRadius: 4
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { labels: { color: '#a1a1aa' } } }, scales: { y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#a1a1aa' } }, x: { grid: { display: false }, ticks: { color: '#a1a1aa' } } } }
    });
    
    const categoriesData = <?php 
        $labels = []; $values = [];
        foreach ($statsCategories as $cat) { $labels[] = $cat['categorie']; $values[] = $cat['total']; }
        echo json_encode(['labels' => $labels, 'values' => $values]);
    ?>;
    
    const ctx2 = document.getElementById('themesChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: categoriesData.labels.length ? categoriesData.labels : ['Aucune donnée'],
            datasets: [{ data: categoriesData.values.length ? categoriesData.values : [1], backgroundColor: ['#b6465f', '#9a3a50', '#7a2a3a', '#d45a70', '#e07a8a'], borderWidth: 0 }]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom', labels: { color: '#a1a1aa', font: { size: 11 } } } } }
    });
</script>
</body>
</html>