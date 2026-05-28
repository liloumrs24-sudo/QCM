<?php
require_once 'config.php';

// Informations du compte professeur
$email = 'profteacher@gmail.com';
$password = 'Mimilala99...';
$nom = 'Dupont';
$prenom = 'Jean';
$role = 'enseignant';  // ← Important !

// Vérifier si la colonne role accepte 'enseignant'
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'role'");
    $column = $stmt->fetch();
    
    if ($column && !str_contains($column['Type'], 'enseignant')) {
        echo "⚠️ Le rôle 'enseignant' n'existe pas. Ajout en cours...\n";
        $pdo->exec("ALTER TABLE utilisateurs MODIFY COLUMN role ENUM('admin', 'enseignant', 'user') DEFAULT 'user'");
        echo "✅ Rôle 'enseignant' ajouté avec succès !\n\n";
    }
} catch(PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit;
}

// Vérifier si l'email existe déjà
$stmt = $pdo->prepare("SELECT id, role FROM utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$existingUser = $stmt->fetch();

if ($existingUser) {
    echo "⚠️ Un compte avec cet email existe déjà.\n";
    echo "Rôle actuel : " . $existingUser['role'] . "\n";
    
    if ($existingUser['role'] !== 'enseignant') {
        // Mettre à jour le rôle
        $stmt = $pdo->prepare("UPDATE utilisateurs SET role = 'enseignant' WHERE email = ?");
        $stmt->execute([$email]);
        echo "✅ Rôle mis à jour vers 'enseignant' !\n";
    } else {
        echo "✅ Le compte est déjà enseignant.\n";
    }
} else {
    // Hasher le mot de passe
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insérer le nouvel enseignant
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role, est_bloque, created_at) 
        VALUES (?, ?, ?, ?, 'enseignant', 0, NOW())
    ");
    
    if ($stmt->execute([$email, $hashedPassword, $nom, $prenom])) {
        echo "✅ Compte professeur créé avec succès !\n\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "📧 Email : " . $email . "\n";
        echo "🔑 Mot de passe : " . $password . "\n";
        echo "👨‍🏫 Rôle : Enseignant\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    } else {
        echo "❌ Erreur lors de la création du compte.\n";
        print_r($stmt->errorInfo());
    }
}

// Afficher le compte créé/modifié
echo "📋 Détails du compte enseignant :\n";
$stmt = $pdo->prepare("SELECT id, email, nom, prenom, role, est_bloque, created_at FROM utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "   - ID : " . $user['id'] . "\n";
    echo "   - Nom : " . $user['prenom'] . " " . $user['nom'] . "\n";
    echo "   - Email : " . $user['email'] . "\n";
    echo "   - Rôle : " . $user['role'] . "\n";
    echo "   - Statut : " . ($user['est_bloque'] ? 'Bloqué' : 'Actif') . "\n";
    echo "   - Créé le : " . $user['created_at'] . "\n";
}

echo 
?>