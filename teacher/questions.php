<?php
require_once '../config.php';

if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'enseignant' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../auth/login.php');
    exit;
}

// Ajouter une question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $stmt = $pdo->prepare("INSERT INTO questions (question, reponse1, reponse2, reponse3, reponse4, bonne_reponse, categorie) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['question'], $_POST['reponse1'], $_POST['reponse2'], $_POST['reponse3'], $_POST['reponse4'], $_POST['bonne_reponse'], $_POST['categorie']]);
    header('Location: questions.php');
    exit;
}

// Supprimer une question
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM questions WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: questions.php');
    exit;
}

$questions = $pdo->query("SELECT * FROM questions ORDER BY id DESC")->fetchAll();
$totalQuestions = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Banque de questions - Enseignant</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; color: white; }
        body::before { content: ''; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: radial-gradient(circle at 0% 0%, rgba(182,70,95,0.15), transparent 40%), radial-gradient(circle at 100% 100%, rgba(155,58,80,0.08), transparent 40%); z-index: -2; animation: gradientShift 10s ease infinite; }
        @keyframes gradientShift { 0%,100% { opacity: 1; } 50% { opacity: 0.7; } }
        
        .navbar { position: fixed; top: 0; left: 0; right: 0; padding: 1rem 0; background: rgba(10,10,10,0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05); z-index: 1000; }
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
        .page-header h1 { font-size: 1.8rem; font-weight: 700; background: linear-gradient(135deg, #ffffff, #b6465f); -webkit-background-clip: text; background-clip: text; color: transparent; }
        
        .stats-badge { display: inline-block; background: rgba(20,20,30,0.6); backdrop-filter: blur(10px); border: 1px solid rgba(182,70,95,0.2); border-radius: 50px; padding: 0.5rem 1rem; margin-bottom: 1.5rem; font-size: 0.85rem; color: #b6465f; }
        .form-card { background: rgba(20,20,30,0.6); backdrop-filter: blur(10px); border: 1px solid rgba(182,70,95,0.2); border-radius: 24px; padding: 1.5rem; margin-bottom: 2rem; }
        .form-card h2 { font-size: 1.2rem; font-weight: 600; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: #a1a1aa; margin-bottom: 0.5rem; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 0.75rem; background: rgba(10,10,10,0.8); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; color: white; font-family: 'Inter', sans-serif; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #b6465f; }
        .full-width { grid-column: span 2; }
        .btn-primary { background: linear-gradient(135deg, #b6465f, #9a3a50); color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 50px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(182,70,95,0.4); }
        
        .table-card { background: rgba(20,20,30,0.6); backdrop-filter: blur(10px); border: 1px solid rgba(182,70,95,0.2); border-radius: 24px; overflow: hidden; }
        .table-header { padding: 1rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .table-header h3 { font-size: 1rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }
        table { width: 100%; }
        th, td { padding: 1rem 1.5rem; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05); }
        th { color: #a1a1aa; font-size: 0.75rem; text-transform: uppercase; background: rgba(0,0,0,0.2); }
        tr:hover td { background: rgba(182,70,95,0.05); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 50px; font-size: 0.7rem; background: rgba(182,70,95,0.2); color: #b6465f; }
        .btn-icon { padding: 0.4rem 0.8rem; border-radius: 8px; text-decoration: none; font-size: 0.7rem; background: rgba(239,68,68,0.2); color: #f87171; transition: all 0.3s; display: inline-block; }
        .btn-icon:hover { background: #ef4444; color: white; }
        footer { text-align: center; padding: 2rem; border-top: 1px solid rgba(255,255,255,0.05); color: #71717a; font-size: 0.75rem; margin-top: 2rem; }
        
        @media (max-width: 768px) { .container { padding: 0 1rem; } .nav-links { display: none; } .form-grid { grid-template-columns: 1fr; } .full-width { grid-column: span 1; } }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="nav-content">
            <a href="dashboard.php" class="logo"><div class="logo-icon"><span>Q</span></div><span class="logo-text">LETI QCM Enseignant</span></a>
            <div class="nav-links">
                <a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="questions.php" class="active"><i class="fas fa-database"></i> Banque</a>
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
            <h1><i class="fas fa-database"></i> Banque de questions</h1>
            <p><i class="fas fa-info-circle"></i> Gérez toutes vos questions pédagogiques</p>
        </div>

        <div class="stats-badge"><i class="fas fa-database"></i> Total : <?php echo $totalQuestions; ?> questions</div>

        <!-- Formulaire -->
        <div class="form-card">
            <h2><i class="fas fa-plus-circle"></i> Ajouter une nouvelle question</h2>
            <form method="POST">
                <div class="form-group full-width">
                    <label><i class="fas fa-question-circle"></i> Question</label>
                    <textarea name="question" rows="3" required placeholder="Saisissez votre question ici..."></textarea>
                </div>
                <div class="form-grid">
                    <div class="form-group"><label><i class="fas fa-check-circle"></i> Réponse 1</label><input type="text" name="reponse1" required placeholder="Réponse A"></div>
                    <div class="form-group"><label><i class="fas fa-check-circle"></i> Réponse 2</label><input type="text" name="reponse2" required placeholder="Réponse B"></div>
                    <div class="form-group"><label><i class="fas fa-check-circle"></i> Réponse 3</label><input type="text" name="reponse3" required placeholder="Réponse C"></div>
                    <div class="form-group"><label><i class="fas fa-check-circle"></i> Réponse 4</label><input type="text" name="reponse4" required placeholder="Réponse D"></div>
                    <div class="form-group"><label><i class="fas fa-star"></i> Bonne réponse</label><select name="bonne_reponse"><option value="1">Réponse 1</option><option value="2">Réponse 2</option><option value="3">Réponse 3</option><option value="4">Réponse 4</option></select></div>
                    <div class="form-group"><label><i class="fas fa-tag"></i> Catégorie</label><input type="text" name="categorie" placeholder="Ex: Réseaux, Programmation..."></div>
                </div>
                <button type="submit" name="add_question" class="btn-primary"><i class="fas fa-save"></i> Ajouter la question</button>
            </form>
        </div>

        <!-- Liste -->
        <div class="table-card">
            <div class="table-header"><h3><i class="fas fa-list"></i> Toutes les questions</h3></div>
            <table>
                <thead><tr><th><i class="fas fa-hashtag"></i> ID</th><th><i class="fas fa-question"></i> Question</th><th><i class="fas fa-list-check"></i> Réponses</th><th><i class="fas fa-star"></i> Bonne</th><th><i class="fas fa-tag"></i> Catégorie</th><th><i class="fas fa-trash"></i> Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($questions as $q): ?>
                    <tr>
                        <td><?php echo $q['id']; ?></td>
                        <td><i class="fas fa-question-circle"></i> <?php echo htmlspecialchars(substr($q['question'], 0, 60)) . (strlen($q['question']) > 60 ? '...' : ''); ?></td>
                        <td style="font-size:0.7rem"><i class="fas fa-1"></i> <?php echo htmlspecialchars(substr($q['reponse1'], 0, 20)); ?><br><i class="fas fa-2"></i> <?php echo htmlspecialchars(substr($q['reponse2'], 0, 20)); ?><br><i class="fas fa-3"></i> <?php echo htmlspecialchars(substr($q['reponse3'], 0, 20)); ?><br><i class="fas fa-4"></i> <?php echo htmlspecialchars(substr($q['reponse4'], 0, 20)); ?></td>
                        <td><span class="badge"><i class="fas fa-check-circle"></i> <?php echo $q['bonne_reponse']; ?></span></td>
                        <td><span class="badge"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($q['categorie'] ?? '-'); ?></span></td>
                        <td><a href="?delete=<?php echo $q['id']; ?>" class="btn-icon" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash-alt"></i> Supprimer</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<footer><div class="container"><p><i class="far fa-copyright"></i> 2026 LETI QCM - Espace Enseignant</p></div></footer>
</body>
</html>