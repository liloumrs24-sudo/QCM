<?php
require_once '../config.php';
requireAdmin();

// Récupérer les filtres
$filtres = [
    'role' => $_GET['role'] ?? 'tous',
    'statut' => $_GET['statut'] ?? 'tous',
    'search' => $_GET['search'] ?? '',
    'limit' => 20,
    'offset' => ((($_GET['page'] ?? 1) - 1) * 20)
];

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $userId = $_POST['user_id'];
    
    switch ($_POST['action']) {
        case 'block':
            $stmt = $pdo->prepare("UPDATE utilisateurs SET est_bloque = 1 WHERE id = ? AND role != 'admin'");
            $stmt->execute([$userId]);
            $success = "Utilisateur bloqué";
            break;
        case 'unblock':
            $stmt = $pdo->prepare("UPDATE utilisateurs SET est_bloque = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            $success = "Utilisateur débloqué";
            break;
        case 'delete':
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role != 'admin'");
            $stmt->execute([$userId]);
            $success = "Utilisateur supprimé";
            break;
        case 'change_role':
            if ($_POST['new_role'] !== 'admin' || $_SESSION['user_role'] === 'admin') {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET role = ? WHERE id = ? AND id != ?");
                $stmt->execute([$_POST['new_role'], $userId, $_SESSION['user_id']]);
                $success = "Rôle modifié";
            }
            break;
    }
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// Récupérer les utilisateurs
$users = filtrerUtilisateurs($pdo, $filtres);
$totalUsers = compterUtilisateursFiltres($pdo, $filtres);
$totalPages = ceil($totalUsers / $filtres['limit']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion utilisateurs - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0F1117; color: #F5F7FA; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 2rem; }
        
        /* Navbar */
        .navbar { position: fixed; top: 0; left: 0; right: 0; background: rgba(15,17,23,0.95); backdrop-filter: blur(10px); padding: 1rem 0; border-bottom: 1px solid rgba(255,107,129,0.2); z-index: 1000; }
        .nav-content { display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 0.75rem; text-decoration: none; }
        .logo-icon { width: 38px; height: 38px; background: linear-gradient(135deg, #FF6B81, #7C5CFF); border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .logo-icon span { color: white; font-weight: 700; }
        .logo-text { color: #F5F7FA; font-size: 1.2rem; font-weight: 600; }
        .nav-links { display: flex; gap: 2rem; }
        .nav-links a { text-decoration: none; color: #A0A5B5; transition: color 0.3s; }
        .nav-links a:hover, .nav-links a.active { color: #FF6B81; }
        
        /* Main */
        .admin-wrapper { padding: 6rem 2rem 4rem; min-height: 100vh; }
        .page-header { margin-bottom: 2rem; }
        .page-header h1 { font-size: 1.8rem; background: linear-gradient(135deg, #F5F7FA, #FF6B81); -webkit-background-clip: text; background-clip: text; color: transparent; }
        
        /* Filtres */
        .filters-bar { background: rgba(26,29,38,0.7); border-radius: 24px; padding: 1.5rem; margin-bottom: 2rem; border: 1px solid rgba(255,107,129,0.15); }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 1rem; margin-bottom: 1rem; }
        .filter-group { display: flex; flex-direction: column; gap: 0.5rem; }
        .filter-group label { font-size: 0.8rem; color: #A0A5B5; }
        .filter-group select, .filter-group input { padding: 0.7rem 1rem; background: rgba(15,17,23,0.8); border: 1px solid rgba(255,107,129,0.2); border-radius: 12px; color: #F5F7FA; }
        .btn-filter { background: linear-gradient(135deg, #FF6B81, #e55a6f); color: white; padding: 0.7rem 1.5rem; border: none; border-radius: 50px; cursor: pointer; }
        .btn-reset { background: rgba(26,29,38,0.8); color: #A0A5B5; padding: 0.7rem 1.5rem; border: 1px solid rgba(255,107,129,0.3); border-radius: 50px; text-decoration: none; }
        
        /* Table */
        .table-container { background: rgba(26,29,38,0.7); border-radius: 24px; overflow-x: auto; padding: 1rem; border: 1px solid rgba(255,107,129,0.15); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid rgba(255,107,129,0.08); }
        th { color: #A0A5B5; }
        tr:hover { background: rgba(255,107,129,0.05); }
        
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 50px; font-size: 0.75rem; font-weight: 600; }
        .badge-admin { background: linear-gradient(135deg, #FF6B81, #e55a6f); color: white; }
        .badge-enseignant { background: rgba(124,92,255,0.2); color: #7C5CFF; }
        .badge-user { background: rgba(255,255,255,0.1); color: #A0A5B5; }
        .badge-bloque { background: rgba(239,68,68,0.2); color: #f87171; }
        .badge-actif { background: rgba(16,185,129,0.2); color: #10b981; }
        
        .btn-icon { padding: 0.4rem 0.8rem; border: none; border-radius: 8px; cursor: pointer; font-size: 0.75rem; margin: 0 0.2rem; }
        .btn-block { background: rgba(245,158,11,0.2); color: #fbbf24; }
        .btn-block:hover { background: #f59e0b; color: white; }
        .btn-delete { background: rgba(239,68,68,0.2); color: #f87171; }
        .btn-delete:hover { background: #ef4444; color: white; }
        .role-select { background: rgba(15,17,23,0.8); border: 1px solid rgba(255,107,129,0.2); border-radius: 8px; color: #F5F7FA; padding: 0.3rem 0.5rem; font-size: 0.75rem; }
        
        .alert { padding: 0.8rem 1rem; border-radius: 12px; margin-bottom: 1rem; }
        .alert-success { background: rgba(16,185,129,0.1); color: #34d399; border-left: 3px solid #10b981; }
        
        .pagination { display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem; }
        .pagination a { padding: 0.5rem 1rem; background: rgba(26,29,38,0.7); border-radius: 8px; text-decoration: none; color: #A0A5B5; }
        .pagination a:hover, .pagination .active { background: #FF6B81; color: white; }
        
        footer { text-align: center; padding: 2rem; border-top: 1px solid rgba(255,107,129,0.1); color: #A0A5B5; font-size: 0.75rem; margin-top: 2rem; }
        
        @media (max-width: 768px) { .container { padding: 0 1rem; } .nav-links { display: none; } }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="nav-content">
            <a href="dashboard.php" class="logo">
                <div class="logo-icon"><span>Q</span></div>
                <span class="logo-text">LETI QCM Admin</span>
            </a>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="users.php" class="active">Utilisateurs</a>
                <a href="questions.php">Questions</a>
                <a href="../auth/logout.php">Déconnexion</a>
            </div>
        </div>
    </div>
</nav>

<div class="admin-wrapper">
    <div class="container">
        <div class="page-header">
            <h1>👥 Gestion des utilisateurs</h1>
            <p>Filtrez et gérez tous les comptes</p>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Filtres -->
        <div class="filters-bar">
            <form method="GET">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Rôle</label>
                        <select name="role">
                            <option value="tous" <?php echo $filtres['role'] == 'tous' ? 'selected' : ''; ?>>Tous</option>
                            <option value="admin" <?php echo $filtres['role'] == 'admin' ? 'selected' : ''; ?>>Administrateurs</option>
                            <option value="enseignant" <?php echo $filtres['role'] == 'enseignant' ? 'selected' : ''; ?>>Enseignants</option>
                            <option value="user" <?php echo $filtres['role'] == 'user' ? 'selected' : ''; ?>>Élèves</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Statut</label>
                        <select name="statut">
                            <option value="tous" <?php echo $filtres['statut'] == 'tous' ? 'selected' : ''; ?>>Tous</option>
                            <option value="actif" <?php echo $filtres['statut'] == 'actif' ? 'selected' : ''; ?>>Actifs</option>
                            <option value="bloque" <?php echo $filtres['statut'] == 'bloque' ? 'selected' : ''; ?>>Bloqués</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Recherche</label>
                        <input type="text" name="search" placeholder="Nom, email..." value="<?php echo htmlspecialchars($filtres['search']); ?>">
                    </div>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="submit" class="btn-filter">🔍 Appliquer</button>
                    <a href="users.php" class="btn-reset">↺ Réinitialiser</a>
                </div>
            </form>
        </div>

        <!-- Tableau -->
        <div class="table-container">
            <form method="POST" id="actionsForm">
                <input type="hidden" name="user_id" id="action_user_id">
                <input type="hidden" name="action" id="action_type">
                <input type="hidden" name="new_role" id="action_new_role">
                
                <table>
                    <thead>
                        <tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Inscrit le</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:3rem;">Aucun utilisateur trouvé</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <span class="badge badge-admin">👑 Admin</span>
                                    <?php elseif ($user['role'] === 'enseignant'): ?>
                                        <span class="badge badge-enseignant">📚 Enseignant</span>
                                    <?php else: ?>
                                        <span class="badge badge-user">🎓 Élève</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['est_bloque']): ?>
                                        <span class="badge badge-bloque">🔒 Bloqué</span>
                                    <?php else: ?>
                                        <span class="badge badge-actif">✅ Actif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['role'] !== 'admin' || $_SESSION['user_id'] == $user['id']): ?>
                                        <?php if ($user['est_bloque']): ?>
                                            <button type="button" class="btn-icon btn-block" onclick="confirmAction(<?php echo $user['id']; ?>, 'unblock')">🔓 Débloquer</button>
                                        <?php else: ?>
                                            <button type="button" class="btn-icon btn-block" onclick="confirmAction(<?php echo $user['id']; ?>, 'block')">🔒 Bloquer</button>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['role'] !== 'admin'): ?>
                                            <button type="button" class="btn-icon btn-delete" onclick="confirmAction(<?php echo $user['id']; ?>, 'delete')">🗑️ Supprimer</button>
                                        <?php endif; ?>
                                        
                                        <select class="role-select" onchange="changeRole(<?php echo $user['id']; ?>, this.value)">
                                            <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>Élève</option>
                                            <option value="enseignant" <?php echo $user['role'] == 'enseignant' ? 'selected' : ''; ?>>Enseignant</option>
                                            <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            <?php endif; ?>
                                        </select>
                                    <?php else: ?>
                                        <span style="color:#6B7280;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </form>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&role=<?php echo urlencode($filtres['role']); ?>&statut=<?php echo urlencode($filtres['statut']); ?>&search=<?php echo urlencode($filtres['search']); ?>" 
                   class="<?php echo $i == ($_GET['page'] ?? 1) ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function confirmAction(userId, action) {
    let message = action === 'block' ? 'Bloquer cet utilisateur ?' : (action === 'unblock' ? 'Débloquer ?' : 'Supprimer ?');
    if (confirm(message)) {
        document.getElementById('action_user_id').value = userId;
        document.getElementById('action_type').value = action;
        document.getElementById('actionsForm').submit();
    }
}
function changeRole(userId, newRole) {
    if (confirm('Changer le rôle ?')) {
        document.getElementById('action_user_id').value = userId;
        document.getElementById('action_type').value = 'change_role';
        document.getElementById('action_new_role').value = newRole;
        document.getElementById('actionsForm').submit();
    }
}
</script>

<footer>
    <div class="container">
        <p>© 2026 LETI QCM - Administration</p>
    </div>
</footer>

</body>
</html>