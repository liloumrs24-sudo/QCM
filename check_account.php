<?php
require_once 'config.php';

$email = 'profteacher@gmail.com';

// Récupérer l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "=== COMPTE TROUVÉ ===\n";
    echo "ID: " . $user['id'] . "\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Nom: " . $user['prenom'] . " " . $user['nom'] . "\n";
    echo "Rôle: " . $user['role'] . "\n";
    echo "Hash stocké: " . $user['mot_de_passe'] . "\n\n";
    
    // Tester différents mots de passe
    $passwords_to_test = ['Mimilala99...', 'Mimilala99', 'mimilala99...', 'Mimilala99..'];
    
    echo "=== TEST DES MOTS DE PASSE ===\n";
    foreach ($passwords_to_test as $test_password) {
        if (password_verify($test_password, $user['mot_de_passe'])) {
            echo "✅ MOT DE PASSE VALIDE : " . $test_password . "\n";
        } else {
            echo "❌ Invalide : " . $test_password . "\n";
        }
    }
    
    // Réinitialiser le mot de passe
    echo "\n=== RÉINITIALISATION ===\n";
    $new_password = 'Mimilala99...';
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    $update = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE email = ?");
    $update->execute([$new_hash, $email]);
    
    echo "✅ Mot de passe réinitialisé à : " . $new_password . "\n";
    echo "Nouveau hash : " . $new_hash . "\n";
    
    // Vérifier la réinitialisation
    $stmt2 = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE email = ?");
    $stmt2->execute([$email]);
    $new_hash_stored = $stmt2->fetchColumn();
    
    if (password_verify($new_password, $new_hash_stored)) {
        echo "✅ Vérification post-réinitialisation : OK !\n";
    }
    
} else {
    echo "❌ Aucun compte trouvé avec l'email : " . $email . "\n";
    
    // Créer le compte
    echo "\n=== CRÉATION DU COMPTE ===\n";
    $new_password = 'Mimilala99...';
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    $insert = $pdo->prepare("
        INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role, est_bloque, created_at) 
        VALUES (?, ?, 'Dupont', 'Jean', 'enseignant', 0, NOW())
    ");
    $insert->execute([$email, $new_hash]);
    
    echo "✅ Compte créé !\n";
    echo "Email: " . $email . "\n";
    echo "Mot de passe: " . $new_password . "\n";
}
?>