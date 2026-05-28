<?php
require_once '../config.php';

// Vérifier que l'utilisateur est enseignant ou admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'enseignant' && $_SESSION['user_role'] !== 'admin')) {
    header('Location: ../auth/login.php');
    exit;
}

$qcm_id = isset($_GET['qcm_id']) ? (int)$_GET['qcm_id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : 'csv';

if ($qcm_id == 0) {
    die("Aucun QCM sélectionné");
}

// Récupérer les tentatives
$stmt = $pdo->prepare("
    SELECT 
        tq.id,
        tq.score,
        tq.score_max,
        tq.duree,
        tq.date_passage,
        u.nom,
        u.prenom,
        u.email,
        e.num_etudiant,
        c.nom as classe_nom,
        q.titre as qcm_titre
    FROM tentatives_qcm tq
    JOIN eleves e ON tq.eleve_id = e.id
    JOIN utilisateurs u ON e.user_id = u.id
    LEFT JOIN classes c ON e.classe_id = c.id
    JOIN qcms q ON tq.qcm_id = q.id
    WHERE tq.qcm_id = ?
    ORDER BY tq.date_passage DESC
");
$stmt->execute([$qcm_id]);
$tentatives = $stmt->fetchAll();

// Calcul de la note sur 20
foreach ($tentatives as &$t) {
    $t['note_20'] = $t['score_max'] > 0 ? round(($t['score'] / $t['score_max']) * 20, 1) : 0;
}

// Export CSV
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="export_notes_qcm_' . $qcm_id . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Entête CSV
    fputcsv($output, ['Nom', 'Prénom', 'Email', 'N° Étudiant', 'Classe', 'Note /20', 'Score', 'Score Max', 'Durée (sec)', 'Date']);
    
    // Données
    foreach ($tentatives as $t) {
        fputcsv($output, [
            $t['nom'],
            $t['prenom'],
            $t['email'],
            $t['num_etudiant'] ?? '',
            $t['classe_nom'] ?? '',
            $t['note_20'],
            $t['score'],
            $t['score_max'],
            $t['duree'],
            $t['date_passage']
        ]);
    }
    
    fclose($output);
    exit;
}

// Affichage HTML
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Export des notes</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; color: white; padding: 2rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); }
        th { background: rgba(182,70,95,0.2); }
        .btn { display: inline-block; padding: 0.5rem 1rem; background: #b6465f; color: white; text-decoration: none; border-radius: 8px; margin: 0.5rem; }
    </style>
</head>
<body>
    <h1>📊 Export des notes</h1>
    <a href="?qcm_id=<?php echo $qcm_id; ?>&format=csv" class="btn">📥 Télécharger CSV</a>
    <a href="analytics.php?qcm_id=<?php echo $qcm_id; ?>" class="btn">← Retour</a>
    
    <table>
        <thead>
            <tr><th>Nom</th><th>Prénom</th><th>Classe</th><th>Note /20</th><th>Score</th><th>Date</th></tr>
        </thead>
        <tbody>
            <?php foreach ($tentatives as $t): ?>
            <tr>
                <td><?php echo htmlspecialchars($t['nom']); ?></td>
                <td><?php echo htmlspecialchars($t['prenom']); ?></td>
                <td><?php echo htmlspecialchars($t['classe_nom'] ?? '-'); ?></td>
                <td><strong><?php echo $t['note_20']; ?>/20</strong></td>
                <td><?php echo $t['score']; ?>/<?php echo $t['score_max']; ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($t['date_passage'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>