<?php
require_once '../config.php';

// Vérifier que l'utilisateur est enseignant ou admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'enseignant' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../auth/login.php');
    exit;
}

$message = '';
$messageType = '';

// ========== CRÉATION D'UN NOUVEAU QCM ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_qcm'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $duree_limite = (int)$_POST['duree_limite'];
    $tentative_max = (int)$_POST['tentative_max'];
    $ordre_aleatoire = isset($_POST['ordre_aleatoire']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        INSERT INTO qcms (titre, description, duree_limite, tentative_max, ordre_aleatoire, created_by) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$titre, $description, $duree_limite, $tentative_max, $ordre_aleatoire, $_SESSION['user_id']])) {
        $qcmId = $pdo->lastInsertId();
        
        // Ajouter les questions sélectionnées
        if (isset($_POST['questions']) && is_array($_POST['questions'])) {
            $stmt2 = $pdo->prepare("INSERT INTO qcm_questions (qcm_id, question_id, points, ordre) VALUES (?, ?, ?, ?)");
            $ordre = 0;
            foreach ($_POST['questions'] as $questionId) {
                $points = $_POST['points_' . $questionId] ?? 1;
                $stmt2->execute([$qcmId, $questionId, $points, $ordre++]);
            }
        }
        
        $message = "QCM créé avec succès !";
        $messageType = "success";
    } else {
        $message = "Erreur lors de la création du QCM.";
        $messageType = "danger";
    }
}

// ========== RÉCUPÉRATION DES DONNÉES ==========
// Toutes les questions disponibles
$questions = $pdo->query("
    SELECT q.*, 
           COUNT(DISTINCT tq.id) as nb_utilisations
    FROM questions q
    LEFT JOIN qcm_questions tq ON q.id = tq.question_id
    GROUP BY q.id
    ORDER BY q.categorie, q.id DESC
")->fetchAll();

// Catégories distinctes
$categories = $pdo->query("SELECT DISTINCT categorie FROM questions WHERE categorie IS NOT NULL")->fetchAll();

// Niveaux distincts
$niveaux = $pdo->query("SELECT DISTINCT niveau FROM questions WHERE niveau IS NOT NULL")->fetchAll();

// QCM existants
$qcms = $pdo->query("
    SELECT q.*, u.prenom, u.nom,
           (SELECT COUNT(*) FROM qcm_questions WHERE qcm_id = q.id) as nb_questions
    FROM qcms q
    LEFT JOIN utilisateurs u ON q.created_by = u.id
    ORDER BY q.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création QCM - Enseignant</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; min-height: 100vh; }
        
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 0% 0%, rgba(182,70,95,0.15), transparent 40%),
                        radial-gradient(circle at 100% 100%, rgba(155,58,80,0.08), transparent 40%);
            z-index: -2;
            animation: gradientShift 10s ease infinite;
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
        .nav-links a:hover { color: #b6465f; }
        .btn-nav { background: linear-gradient(135deg, #b6465f, #9a3a50); color: white !important; padding: 0.5rem 1.2rem; border-radius: 40px; }
        
        .main-wrapper { min-height: 100vh; padding: 6rem 2rem 4rem; }
        
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .page-header { margin-bottom: 2rem; animation: fadeInUp 0.6s ease; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; margin-bottom: 0.5rem; background: linear-gradient(135deg, #ffffff, #b6465f); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .page-header p { color: #a1a1aa; }
        
        .form-card, .table-card {
            background: rgba(20,20,30,0.6); backdrop-filter: blur(10px);
            border: 1px solid rgba(182,70,95,0.2); border-radius: 24px;
            padding: 1.5rem; margin-bottom: 2rem;
            transition: all 0.3s; animation: fadeInUp 0.6s ease 0.15s both;
        }
        
        .form-card:hover, .table-card:hover { border-color: rgba(182,70,95,0.4); transform: translateY(-2px); }
        
        .form-card h2, .table-card h3 { font-size: 1.2rem; font-weight: 600; margin-bottom: 1rem; color: white; display: flex; align-items: center; gap: 0.5rem; }
        .form-card h2 i, .table-card h3 i { color: #b6465f; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #a1a1aa; margin-bottom: 0.5rem; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%; padding: 0.75rem; background: rgba(10,10,10,0.8);
            border: 1px solid rgba(255,255,255,0.08); border-radius: 16px;
            font-family: 'Inter', sans-serif; font-size: 0.9rem; color: white;
            transition: all 0.3s;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none; border-color: #b6465f; box-shadow: 0 0 0 3px rgba(182,70,95,0.15);
        }
        
        .checkbox-group { display: flex; align-items: center; gap: 0.5rem; margin: 1rem 0; }
        .checkbox-group input { width: auto; margin: 0; }
        
        .btn-primary {
            background: linear-gradient(135deg, #b6465f, #9a3a50); color: white;
            padding: 0.75rem 1.5rem; border: none; border-radius: 50px;
            font-weight: 600; cursor: pointer; transition: all 0.3s;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(182,70,95,0.4); }
        
        .questions-list { max-height: 400px; overflow-y: auto; margin: 1rem 0; }
        .question-item {
            background: rgba(10,10,10,0.5); border: 1px solid rgba(255,255,255,0.05);
            border-radius: 12px; padding: 1rem; margin-bottom: 0.5rem;
            display: flex; align-items: flex-start; gap: 1rem;
        }
        .question-item input[type="checkbox"] { width: 20px; height: 20px; margin-top: 0.25rem; accent-color: #b6465f; }
        .question-content { flex: 1; }
        .question-text { font-weight: 500; margin-bottom: 0.25rem; }
        .question-meta { font-size: 0.7rem; color: #a1a1aa; }
        .question-points { width: 80px; }
        .question-points input { width: 100%; padding: 0.3rem; text-align: center; }
        
        .badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 50px; font-size: 0.65rem; margin-right: 0.5rem; }
        .badge-info { background: rgba(182,70,95,0.2); color: #b6465f; }
        
        table { width: 100%; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05); }
        th { color: #a1a1aa; font-size: 0.75rem; text-transform: uppercase; background: rgba(0,0,0,0.2); }
        tr:hover td { background: rgba(182,70,95,0.05); }
        
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1rem; }
        .alert-success { background: rgba(16,185,129,0.2); color: #34d399; border-left: 3px solid #10b981; }
        .alert-danger { background: rgba(239,68,68,0.2); color: #f87171; border-left: 3px solid #ef4444; }
        
        .btn-icon { padding: 0.3rem 0.6rem; border-radius: 8px; text-decoration: none; font-size: 0.7rem; }
        .btn-edit { background: rgba(245,158,11,0.2); color: #fbbf24; }
        
        footer { text-align: center; padding: 2rem; border-top: 1px solid rgba(255,255,255,0.05); color: #71717a; font-size: 0.75rem; margin-top: 2rem; }
        
        @media (max-width: 768px) {
            .container { padding: 0 1rem; }
            .nav-links { display: none; }
            .form-grid { grid-template-columns: 1fr; }
        }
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
                <a href="dashboard.php">Dashboard</a>
                <a href="questions.php">Banque</a>
                <a href="qcm_builder.php" style="color: #b6465f;">Créer QCM</a>
                <a href="analytics.php">Analyses</a>
                <a href="../auth/logout.php" class="btn-nav">Déconnexion</a>
            </div>
        </div>
    </div>
</nav>

<div class="main-wrapper">
    <div class="container">
        
        <div class="page-header">
            <h1>📝 Création de QCM</h1>
            <p>Assemblez vos questions et configurez vos examens</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Formulaire de création QCM -->
        <div class="form-card">
            <h2><i class="fas fa-plus-circle"></i> Nouveau QCM</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Titre du QCM</label>
                        <input type="text" name="titre" required placeholder="Ex: Réseaux Avancés - Chapitre 1">
                    </div>
                    <div class="form-group">
                        <label>Durée limite (minutes)</label>
                        <input type="number" name="duree_limite" value="30" min="1" max="180">
                    </div>
                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description" rows="2" placeholder="Description du QCM..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Tentatives autorisées</label>
                        <select name="tentative_max">
                            <option value="1">1 seule tentative</option>
                            <option value="2">2 tentatives</option>
                            <option value="3">3 tentatives</option>
                            <option value="0">Illimité</option>
                        </select>
                    </div>
                    <div class="checkbox-group">
                        <input type="checkbox" name="ordre_aleatoire" id="ordre_aleatoire" checked>
                        <label for="ordre_aleatoire" style="margin:0; text-transform:none;">🔀 Ordre aléatoire des questions</label>
                    </div>
                </div>

                <h3 style="margin: 1.5rem 0 1rem 0; color: white;">📋 Sélection des questions</h3>
                
                <div class="questions-list">
                    <?php foreach ($questions as $q): ?>
                    <div class="question-item">
                        <input type="checkbox" name="questions[]" value="<?php echo $q['id']; ?>" id="q_<?php echo $q['id']; ?>">
                        <div class="question-content">
                            <div class="question-text"><?php echo htmlspecialchars($q['question']); ?></div>
                            <div class="question-meta">
                                <span class="badge badge-info"><?php echo htmlspecialchars($q['categorie'] ?? 'Non classé'); ?></span>
                                <span class="badge badge-info">Niveau: <?php echo htmlspecialchars($q['niveau'] ?? 'BTS1'); ?></span>
                                <span class="badge badge-info">Utilisée: <?php echo $q['nb_utilisations']; ?> fois</span>
                            </div>
                        </div>
                        <div class="question-points">
                            <input type="number" name="points_<?php echo $q['id']; ?>" value="1" step="0.5" min="0.5" max="5" placeholder="Points">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" name="create_qcm" class="btn-primary">
                    <i class="fas fa-save"></i> Créer le QCM
                </button>
            </form>
        </div>

        <!-- Liste des QCM existants -->
        <div class="table-card">
            <h3><i class="fas fa-list"></i> QCM existants</h3>
            <table>
                <thead>
                    <tr><th>Titre</th><th>Questions</th><th>Durée</th><th>Statut</th><th>Créé par</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($qcms as $qcm): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($qcm['titre']); ?></td>
                        <td><?php echo $qcm['nb_questions']; ?> question(s)</td>
                        <td><?php echo $qcm['duree_limite']; ?> min</td>
                        <td>
                            <?php if ($qcm['est_publie']): ?>
                                <span class="badge" style="background:rgba(16,185,129,0.2); color:#34d399;">Publié</span>
                            <?php else: ?>
                                <span class="badge" style="background:rgba(245,158,11,0.2); color:#fbbf24;">Brouillon</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($qcm['prenom'] . ' ' . $qcm['nom']); ?></td>
                        <td>
                            <a href="#" class="btn-icon btn-edit"><i class="fas fa-chart-line"></i> Stats</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<footer>
    <div class="container">
        <p>© 2026 LETI QCM - Espace Enseignant</p>
    </div>
</footer>

</body>
</html>