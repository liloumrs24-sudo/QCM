<?php
require_once '../config.php';

// Vérifier que l'utilisateur est enseignant ou admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'enseignant' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../auth/login.php');
    exit;
}

// Récupérer les filtres
$qcm_id = isset($_GET['qcm_id']) ? (int)$_GET['qcm_id'] : 0;
$classe_id = isset($_GET['classe_id']) ? (int)$_GET['classe_id'] : 0;

// Récupérer la liste des QCM
$qcms = [];
try {
    $qcms = $pdo->query("SELECT id, titre FROM qcms ORDER BY created_at DESC")->fetchAll();
} catch(PDOException $e) {
    $qcms = [];
}

// Récupérer les classes
$classes = [];
try {
    $result = $pdo->query("SHOW TABLES LIKE 'classes'");
    if ($result->rowCount() > 0) {
        $classes = $pdo->query("SELECT id, nom FROM classes ORDER BY id DESC")->fetchAll();
    }
} catch(PDOException $e) {
    $classes = [];
}

// Statistiques globales
$totalQcms = 0;
$totalTentatives = 0;
$moyenneGenerale = 0;
$tauxReussite = 0;

try {
    $totalQcms = $pdo->query("SELECT COUNT(*) FROM qcms")->fetchColumn();
} catch(PDOException $e) { $totalQcms = 0; }

try {
    $totalTentatives = $pdo->query("SELECT COUNT(*) FROM tentatives_qcm")->fetchColumn();
} catch(PDOException $e) { $totalTentatives = 0; }

try {
    $moyenneGenerale = $pdo->query("SELECT AVG(score) FROM tentatives_qcm")->fetchColumn();
    $moyenneGenerale = $moyenneGenerale ? round($moyenneGenerale, 1) : 0;
} catch(PDOException $e) { $moyenneGenerale = 0; }

// Détail du QCM sélectionné
$qcmDetail = null;
$analyseQuestions = [];
if ($qcm_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT q.*, COUNT(tq.id) as nb_tentatives,
                   AVG(tq.score) as moyenne,
                   MAX(tq.score) as meilleur_score,
                   MIN(tq.score) as pire_score
            FROM qcms q
            LEFT JOIN tentatives_qcm tq ON q.id = tq.qcm_id
            WHERE q.id = ?
            GROUP BY q.id
        ");
        $stmt->execute([$qcm_id]);
        $qcmDetail = $stmt->fetch();
    } catch(PDOException $e) { $qcmDetail = null; }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse des résultats - Enseignant</title>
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
        }
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.15s; }
        .stat-card:nth-child(3) { animation-delay: 0.2s; }
        .stat-card:nth-child(4) { animation-delay: 0.25s; }
        
        .stat-card:hover { transform: translateY(-5px); border-color: rgba(182,70,95,0.4); }
        .stat-icon { width: 48px; height: 48px; background: rgba(182,70,95,0.15); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; }
        .stat-icon i { font-size: 1.5rem; color: #b6465f; }
        .stat-value { font-size: 2rem; font-weight: 800; color: #b6465f; }
        .stat-label { color: #a1a1aa; font-size: 0.85rem; margin-top: 0.25rem; }
        
        .filters-bar {
            background: rgba(20,20,30,0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(182,70,95,0.2); border-radius: 24px;
            padding: 1rem; margin-bottom: 2rem;
            display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;
            animation: fadeInUp 0.6s ease 0.3s both;
        }
        .filter-group { display: flex; flex-direction: column; gap: 0.5rem; }
        .filter-group label { font-size: 0.75rem; color: #a1a1aa; text-transform: uppercase; }
        .filter-group select, .filter-group button {
            padding: 0.6rem 1rem; background: rgba(10,10,10,0.8);
            border: 1px solid rgba(255,255,255,0.08); border-radius: 12px;
            color: white; font-family: 'Inter', sans-serif;
        }
        .btn-primary {
            background: linear-gradient(135deg, #b6465f, #9a3a50); color: white;
            padding: 0.6rem 1.2rem; border: none; border-radius: 12px;
            font-weight: 600; cursor: pointer; transition: all 0.3s;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(182,70,95,0.4); }
        
        .card {
            background: rgba(20,20,30,0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(182,70,95,0.2); border-radius: 24px;
            padding: 1.5rem; margin-bottom: 2rem;
            animation: fadeInUp 0.6s ease 0.35s both;
        }
        .card h2 { font-size: 1.2rem; font-weight: 600; margin-bottom: 1rem; color: white; display: flex; align-items: center; gap: 0.5rem; }
        .card h2 i { color: #b6465f; }
        
        .badge {
            display: inline-block; padding: 0.25rem 0.75rem; border-radius: 50px;
            font-size: 0.7rem; font-weight: 500;
        }
        .badge-success { background: rgba(16,185,129,0.2); color: #34d399; }
        .badge-danger { background: rgba(239,68,68,0.2); color: #f87171; }
        .badge-info { background: rgba(182,70,95,0.2); color: #b6465f; }
        
        .progress-bar { width: 100%; height: 8px; background: rgba(255,255,255,0.1); border-radius: 10px; overflow: hidden; margin-top: 5px; }
        .progress-fill { height: 100%; background: #b6465f; border-radius: 10px; transition: width 0.3s; }
        
        footer { text-align: center; padding: 2rem; border-top: 1px solid rgba(255,255,255,0.05); color: #71717a; font-size: 0.75rem; margin-top: 2rem; }
        
        @media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .container { padding: 0 1rem; } .nav-links { display: none; } .stats-grid { grid-template-columns: 1fr; } .filters-bar { flex-direction: column; } }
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
                <a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="questions.php"><i class="fas fa-database"></i> Banque</a>
                <a href="qcm_builder.php"><i class="fas fa-plus-circle"></i> Créer QCM</a>
                <a href="analytics.php" class="active"><i class="fas fa-chart-bar"></i> Analyses</a>
                <a href="../auth/logout.php" class="btn-nav"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</nav>

<div class="main-wrapper">
    <div class="container">
        
        <div class="page-header">
            <h1><i class="fas fa-chart-line"></i> Analyse des résultats</h1>
            <p>Visualisez les performances et identifiez les axes d'amélioration</p>
        </div>

        <!-- Filtres -->
        <div class="filters-bar">
            <div class="filter-group">
                <label><i class="fas fa-file-alt"></i> QCM</label>
                <select name="qcm_id" id="qcm_select">
                    <option value="0">-- Tous les QCM --</option>
                    <?php foreach ($qcms as $qcm): ?>
                        <option value="<?php echo $qcm['id']; ?>" <?php echo $qcm_id == $qcm['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($qcm['titre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-users"></i> Classe</label>
                <select name="classe_id" id="classe_select">
                    <option value="0">-- Toutes les classes --</option>
                    <?php foreach ($classes as $classe): ?>
                        <option value="<?php echo $classe['id']; ?>" <?php echo $classe_id == $classe['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($classe['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <button class="btn-primary" onclick="applyFilters()">
                    <i class="fas fa-search"></i> Appliquer
                </button>
            </div>
        </div>

        <!-- Statistiques globales -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-value"><?php echo $totalQcms; ?></div>
                <div class="stat-label"><i class="fas fa-tasks"></i> QCM créés</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-value"><?php echo $totalTentatives; ?></div>
                <div class="stat-label"><i class="fas fa-users"></i> Tentatives</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-value"><?php echo $moyenneGenerale; ?>/20</div>
                <div class="stat-label"><i class="fas fa-star"></i> Moyenne générale</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                <div class="stat-value"><?php echo $tauxReussite; ?>%</div>
                <div class="stat-label"><i class="fas fa-check-circle"></i> Taux de réussite</div>
            </div>
        </div>

        <?php if ($qcm_id > 0 && $qcmDetail): ?>
        <!-- Détail du QCM -->
        <div class="card">
            <h2><i class="fas fa-chart-simple"></i> <?php echo htmlspecialchars($qcmDetail['titre']); ?></h2>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem;">
                <div><i class="fas fa-hourglass-half"></i> Tentatives: <strong><?php echo $qcmDetail['nb_tentatives']; ?></strong></div>
                <div><i class="fas fa-chart-line"></i> Moyenne: <strong><?php echo round($qcmDetail['moyenne'], 1); ?></strong></div>
                <div><i class="fas fa-trophy" style="color:#34d399;"></i> Meilleur: <strong><?php echo round($qcmDetail['meilleur_score'], 1); ?></strong></div>
                <div><i class="fas fa-exclamation-triangle" style="color:#f87171;"></i> Pire: <strong><?php echo round($qcmDetail['pire_score'], 1); ?></strong></div>
            </div>
        </div>
        
        <?php elseif ($qcm_id == 0): ?>
        <!-- Message sélection -->
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-chart-line" style="font-size: 3rem; color: #b6465f; margin-bottom: 1rem;"></i>
            <h2>Sélectionnez un QCM pour voir les analyses détaillées</h2>
            <p style="color: #a1a1aa; margin-top: 0.5rem;">Choisissez un QCM dans le filtre ci-dessus</p>
        </div>
        <?php endif; ?>

        <!-- Graphique -->
        <div class="card">
            <h2><i class="fas fa-chart-line"></i> Évolution des performances</h2>
            <canvas id="evolutionChart" height="100"></canvas>
        </div>

    </div>
</div>

<footer>
    <div class="container">
        <p><i class="far fa-copyright"></i> 2026 LETI QCM - Espace Enseignant</p>
    </div>
</footer>

<script>
    function applyFilters() {
        const qcmId = document.getElementById('qcm_select').value;
        const classeId = document.getElementById('classe_select').value;
        window.location.href = `analytics.php?qcm_id=${qcmId}&classe_id=${classeId}`;
    }
    
    const ctx = document.getElementById('evolutionChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Sept', 'Oct', 'Nov', 'Déc', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin'],
            datasets: [{
                label: 'Moyenne générale',
                data: [10.5, 11.2, 11.8, 12.1, 12.5, 12.8, 13.2, 13.5, 13.9, 14.2],
                borderColor: '#b6465f',
                backgroundColor: 'rgba(182,70,95,0.05)',
                tension: 0.4, fill: true,
                pointBackgroundColor: '#b6465f', pointBorderColor: 'white', pointRadius: 4
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: true,
            plugins: { legend: { labels: { color: '#a1a1aa' } } },
            scales: { y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#a1a1aa' } }, x: { grid: { display: false }, ticks: { color: '#a1a1aa' } } }
        }
    });
</script>
</body>
</html>