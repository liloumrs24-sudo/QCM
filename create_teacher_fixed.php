<?php
require_once 'config.php';

// Informations du compte
$email = 'profteacher@gmail.com';
$password = 'Mimilala99...';
$nom = 'Dupont';
$prenom = 'Jean';

echo "=== CRÉATION DU COMPTE ENSEIGNANT ===\n\n";

// 1. Vérifier/mettre à jour la structure de la table
try {
    // Vérifier si la colonne role existe
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'role'");
    if (!$stmt->fetch()) {
        echo "Ajout de la colonne role...\n";
        $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN role ENUM('admin', 'enseignant', 'user') DEFAULT 'user'");
    } else {
        // Modifier pour inclure 'enseignant'
        $pdo->exec("ALTER TABLE utilisateurs MODIFY COLUMN role ENUM('admin', 'enseignant', 'user') DEFAULT 'user'");
    }
    echo "✅ Structure de la table vérifiée\n";
} catch(PDOException $e) {
    echo "⚠️ " . $e->getMessage() . "\n";
}

// 2. Générer le hash du mot de passe
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
echo "✅ Hash généré : " . $hashedPassword . "\n\n";

// 3. Vérifier si l'utilisateur existe
$stmt = $pdo->prepare("SELECT id, role FROM utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    // Mettre à jour l'utilisateur existant
    $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, role = 'enseignant', nom = ?, prenom = ? WHERE email = ?");
    $result = $stmt->execute([$hashedPassword, $nom, $prenom, $email]);
    
    if ($result) {
        echo "✅ Compte existant MIS À JOUR avec succès !\n";
    } else {
        echo "❌ Erreur lors de la mise à jour\n";
    }
} else {
    // Créer un nouvel utilisateur
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role, est_bloque, created_at) 
        VALUES (?, ?, ?, ?, 'enseignant', 0, NOW())
    ");
    $result = $stmt->execute([$email, $hashedPassword, $nom, $prenom]);
    
    if ($result) {
        echo "✅ Nouveau compte créé avec succès !\n";
    } else {
        echo "❌ Erreur lors de la création\n";
        print_r($stmt->errorInfo());
    }
}

// 4. Vérification finale
echo "\n=== VÉRIFICATION ===\n";
$stmt = $pdo->prepare("SELECT id, email, nom, prenom, role FROM utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "✅ Compte trouvé en base :\n";
    echo "   - ID : " . $user['id'] . "\n";
    echo "   - Email : " . $user['email'] . "\n";
    echo "   - Nom : " . $user['prenom'] . " " . $user['nom'] . "\n";
    echo "   - Rôle : " . $user['role'] . "\n";
    
    // Tester la vérification du mot de passe
    $testStmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE email = ?");
    $testStmt->execute([$email]);
    $storedHash = $testStmt->fetchColumn();
    
    if (password_verify($password, $storedHash)) {
        echo "   - ✅ Mot de passe valide !\n";
    } else {
        echo "   - ❌ Problème avec le mot de passe\n";
    }
} else {
    echo "❌ Compte non trouvé !\n";
}

echo "\n🔐 Informations de connexion :\n";
echo "   Email : " . $email . "\n";
echo "   Mot de passe : " . $password . "\n";
echo "\n👉 Connectez-vous sur : http://localhost/qcm_app/auth/login.php\n";
?>