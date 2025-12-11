<?php
// fix_admin.php - Script pour créer/corriger le compte admin
require_once 'config/config.php';

echo "<h2>Correction du compte admin EoTick</h2>";

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 1. Vérifier si la table users existe
    $tables = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
    
    if (!$tables) {
        echo "<p style='color: red;'>La table 'users' n'existe pas!</p>";
        // Créer la table
        $sql = "CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            role VARCHAR(20) DEFAULT 'client',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);
        echo "<p>✅ Table 'users' créée</p>";
    }
    
    // 2. Vérifier si l'admin existe
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<p>Compte admin existant:</p>";
        echo "<pre>";
        print_r($admin);
        echo "</pre>";
        
        // Proposer de le mettre à jour
        echo "<h3>Mettre à jour le mot de passe admin</h3>";
        echo "<form method='POST'>";
        echo "<input type='password' name='new_password' placeholder='Nouveau mot de passe'>";
        echo "<button type='submit' name='update'>Mettre à jour</button>";
        echo "</form>";
    } else {
        echo "<p>❌ Aucun compte admin trouvé</p>";
        echo "<h3>Créer un nouveau compte admin</h3>";
        echo "<form method='POST'>";
        echo "<input type='text' name='username' placeholder='admin' value='admin' readonly><br>";
        echo "<input type='password' name='password' placeholder='admin123'><br>";
        echo "<button type='submit' name='create'>Créer l'admin</button>";
        echo "</form>";
    }
    
    // 3. Traiter les formulaires
    if (isset($_POST['create']) && isset($_POST['password'])) {
        $username = 'admin';
        $password = $_POST['password'];
        
        // Créer le hash (utilisez password_hash pour la sécurité)
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $stmt->execute([$username, $hash]);
        
        echo "<p style='color: green;'>✅ Compte admin créé avec succès!</p>";
        echo "<p>Hash généré: " . $hash . "</p>";
        echo "<p>Testez maintenant la connexion avec: admin / " . $password . "</p>";
    }
    
    if (isset($_POST['update']) && isset($_POST['new_password'])) {
        $new_password = $_POST['new_password'];
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $stmt->execute([$hash]);
        
        echo "<p style='color: green;'>✅ Mot de passe admin mis à jour!</p>";
        echo "<p>Nouveau hash: " . $hash . "</p>";
        echo "<p>Utilisez maintenant: admin / " . $new_password . "</p>";
    }
    
    // 4. Option de secours: Créer avec MD5 (si l'ancien système utilisait MD5)
    echo "<hr><h3>Option de secours (MD5)</h3>";
    echo "<p>Si votre ancien système utilisait MD5:</p>";
    echo "<form method='POST'>";
    echo "<input type='hidden' name='md5_fix' value='1'>";
    echo "<input type='password' name='md5_password' placeholder='admin123'>";
    echo "<button type='submit'>Créer avec MD5</button>";
    echo "</form>";
    
    if (isset($_POST['md5_fix'])) {
        $md5_password = $_POST['md5_password'];
        $md5_hash = md5($md5_password);
        
        // Vérifier si l'admin existe
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
        $stmt->execute();
        
        if ($stmt->fetch()) {
            // Mettre à jour
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
            $stmt->execute([$md5_hash]);
            echo "<p style='color: green;'>✅ Mot de passe MD5 mis à jour!</p>";
        } else {
            // Créer
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES ('admin', ?, 'admin')");
            $stmt->execute([$md5_hash]);
            echo "<p style='color: green;'>✅ Compte admin MD5 créé!</p>";
        }
        
        echo "<p>Hash MD5: " . $md5_hash . "</p>";
        echo "<p>Testez avec: admin / " . $md5_password . "</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Erreur: " . $e->getMessage() . "</p>";
}
?>