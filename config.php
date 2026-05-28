<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'questionnaire pro';
$username = 'root';
$password = 'root';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== FONCTIONS D'AUTHENTIFICATION ==========
function estConnecte() { 
    return isset($_SESSION['user_id']); 
}

function estAdmin() { 
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'; 
}

// ⚠️ FONCTION MANQUANTE - À AJOUTER ⚠️
function estEnseignant() { 
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'enseignant'; 
}

function requireAdmin() { 
    if (!estAdmin()) { 
        header('Location: ../index.html'); 
        exit; 
    } 
}

function requireEnseignant() { 
    if (!estAdmin() && !estEnseignant()) { 
        header('Location: ../auth/login.php'); 
        exit; 
    } 
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ========== FONCTIONS DE FILTRAGE ==========
function filtrerUtilisateurs($pdo, $filtres = []) {
    $sql = "SELECT u.*,
            CASE 
                WHEN u.role = 'admin' THEN 'Administrateur'
                WHEN u.role = 'enseignant' THEN 'Enseignant'
                ELSE 'Élève'
            END as role_label,
            CASE 
                WHEN u.est_bloque = 1 THEN 'Bloqué'
                ELSE 'Actif'
            END as statut_label
            FROM utilisateurs u
            WHERE 1=1";
    
    $params = [];
    
    if (!empty($filtres['role']) && $filtres['role'] !== 'tous') {
        $sql .= " AND u.role = ?";
        $params[] = $filtres['role'];
    }
    
    if (!empty($filtres['statut']) && $filtres['statut'] !== 'tous') {
        if ($filtres['statut'] === 'bloque') {
            $sql .= " AND u.est_bloque = 1";
        } elseif ($filtres['statut'] === 'actif') {
            $sql .= " AND u.est_bloque = 0";
        }
    }
    
    if (!empty($filtres['search'])) {
        $sql .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
        $search = "%{$filtres['search']}%";
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }
    
    $sql .= " ORDER BY u.created_at DESC";
    
    if (isset($filtres['limit']) && $filtres['limit'] > 0) {
        $limit = (int)$filtres['limit'];
        $offset = (int)($filtres['offset'] ?? 0);
        $sql .= " LIMIT $limit OFFSET $offset";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function compterUtilisateursFiltres($pdo, $filtres = []) {
    $sql = "SELECT COUNT(*) as total FROM utilisateurs u WHERE 1=1";
    $params = [];
    
    if (!empty($filtres['role']) && $filtres['role'] !== 'tous') {
        $sql .= " AND u.role = ?";
        $params[] = $filtres['role'];
    }
    
    if (!empty($filtres['statut']) && $filtres['statut'] !== 'tous') {
        if ($filtres['statut'] === 'bloque') {
            $sql .= " AND u.est_bloque = 1";
        } elseif ($filtres['statut'] === 'actif') {
            $sql .= " AND u.est_bloque = 0";
        }
    }
    
    if (!empty($filtres['search'])) {
        $sql .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
        $search = "%{$filtres['search']}%";
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return (int)$result['total'];
}
?>