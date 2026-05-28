<?php
// install.php - Script d'installation de la base de données
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'questionnaire_pro';
$username = 'root';
$password = 'root';  // Sur MAMP, le mot de passe root est 'root'

try {
    // Connexion sans sélectionner de base
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>Installation de la base de données</h1>";
    
    // 1. Créer la base de données si elle n'existe pas
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✅ Base de données '$dbname' créée ou existante<br>";
    
    // 2. Utiliser la base de données
    $pdo->exec("USE `$dbname`");
    
    // 3. Créer la table utilisateurs
    $sql = "CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        prenom VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        mot_de_passe VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin', 'enseignant') DEFAULT 'user',
        est_bloque BOOLEAN DEFAULT FALSE,
        date_inscription DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "✅ Table 'utilisateurs' créée<br>";
    
    // 4. Créer la table themes (pour les catégories de questions)
    $sql = "CREATE TABLE IF NOT EXISTS themes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        description TEXT,
        parent_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES themes(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "✅ Table 'themes' créée<br>";
    
    // 5. Créer la table questions
    $sql = "CREATE TABLE IF NOT EXISTS questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        theme_id INT NULL,
        niveau ENUM('BTS1', 'BTS2', 'B1', 'B2', 'B3') DEFAULT 'BTS1',
        type ENUM('QCU', 'QCM') DEFAULT 'QCU',
        enonce TEXT NOT NULL,
        explication TEXT,
        points DECIMAL(5,2) DEFAULT 1.00,
        auteur_id INT,
        est_valide BOOLEAN DEFAULT FALSE,
        valide_par INT,
        date_validation DATETIME,
        taux_reussite DECIMAL(5,2) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL,
        FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
        FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "✅ Table 'questions' créée<br>";
    
    // 6. Créer la table reponses
    $sql = "CREATE TABLE IF NOT EXISTS reponses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        question_id INT NOT NULL,
        texte VARCHAR(500) NOT NULL,
        est_correcte BOOLEAN DEFAULT FALSE,
        ordre INT DEFAULT 0,
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "✅ Table 'reponses' créée<br>";
    
    // 7. Créer la table qcms
    $sql = "CREATE TABLE IF NOT EXISTS qcms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titre VARCHAR(200) NOT NULL,
        description TEXT,
        duree_limite INT COMMENT 'Durée en minutes',
        nb_tentatives_max INT DEFAULT 1,
        aleatoire_questions BOOLEAN DEFAULT FALSE,
        aleatoire_reponses BOOLEAN DEFAULT FALSE,
        date_debut DATETIME,
        date_fin DATETIME,
        est_publie BOOLEAN DEFAULT FALSE,
        cree_par INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    echo "✅ Table 'qcms' créée<br>";
    
    // 8. Créer la table qcm_questions (liaison)
    $sql = "CREATE TABLE IF NOT EXISTS qcm_questions (
        qcm_id INT NOT NULL,
        question_id INT NOT NULL,
        ordre INT DEFAULT 0,
        points_personnalises DECIMAL(5,2) NULL,
        PRIMARY KEY (qcm_id, question_id),
        FOREIGN KEY (qcm_id) REFERENCES qcms(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "✅ Table 'qcm_questions' créée<br>";
    
    // 9. Créer la table tentatives
    $sql = "CREATE TABLE IF NOT EXISTS tentatives (
        id INT AUTO_INCREMENT PRIMARY KEY,
        qcm_id INT NOT NULL,
        utilisateur_id INT NOT NULL,
        date_debut DATETIME,
        date_fin DATETIME,
        score_total DECIMAL(5,2),
        est_termine BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (qcm_id) REFERENCES qcms(id) ON DELETE CASCADE,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "✅ Table 'tentatives' créée<br>";
    
    // 10. Créer la table reponses_tentative
    $sql = "CREATE TABLE IF NOT EXISTS reponses_tentative (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tentative_id INT NOT NULL,
        question_id INT NOT NULL,
        reponse_donnee TEXT,
        est_correcte BOOLEAN,
        temps_secondes INT,
        FOREIGN KEY (tentative_id) REFERENCES tentatives(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "✅ Table 'reponses_tentative' créée<br>";
    
    // 11. Insérer un compte administrateur par défaut
    $email = 'admin@leti.com';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $date = date('Y-m-d H:i:s');
    
    // Vérifier si l'admin existe déjà
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() == 0) {
        $sql = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, date_inscription) 
                VALUES ('Admin', 'LETI', ?, ?, 'admin', ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email, $password, $date]);
        echo "✅ Compte administrateur créé<br>";
        echo "   Email: admin@leti.com<br>";
        echo "   Mot de passe: admin123<br>";
    } else {
        echo "⚠️ Compte administrateur existe déjà<br>";
    }
    
    // 12. Insérer un compte enseignant par défaut
    $email = 'prof@leti.com';
    $password = password_hash('prof123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() == 0) {
        $sql = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, date_inscription) 
                VALUES ('Prof', 'LETI', ?, ?, 'enseignant', ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email, $password, $date]);
        echo "✅ Compte enseignant créé<br>";
        echo "   Email: prof@leti.com<br>";
        echo "   Mot de passe: prof123<br>";
    } else {
        echo "⚠️ Compte enseignant existe déjà<br>";
    }
    
    // 13. Insérer des thèmes par défaut
    $themes = [
        ['Réseaux', 'Questions sur les réseaux informatiques, pfSense, VLANs...'],
        ['Base de données', 'SQL, MySQL, conception de BDD...'],
        ['Cybersécurité', 'Firewall, VPN, sécurité réseau...'],
        ['Programmation', 'PHP, Python, algorithmes...'],
        ['Systèmes', 'Linux, Windows, virtualisation...']
    ];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM themes");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $sql = "INSERT INTO themes (nom, description) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        foreach ($themes as $theme) {
            $stmt->execute($theme);
        }
        echo "✅ Thèmes par défaut ajoutés<br>";
    }
    
    echo "<hr>";
    echo "<h2>🎉 Installation terminée !</h2>";
    echo "<p>Vous pouvez maintenant vous connecter :</p>";
    echo "<ul>";
    echo "<li><strong>Admin</strong> : admin@leti.com / admin123</li>";
    echo "<li><strong>Enseignant</strong> : prof@leti.com / prof123</li>";
    echo "</ul>";
    echo "<p><a href='auth/login.php' class='btn btn-primary'>Aller à la page de connexion</a></p>";
    
} catch(PDOException $e) {
    die("<h2>❌ Erreur d'installation</h2><p>" . $e->getMessage() . "</p>");
}
?>