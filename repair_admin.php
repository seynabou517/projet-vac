<?php
// repair_admin.php - À placer à la racine de votre site
require_once 'config/config.php';

echo "<h2>Réparation du compte administrateur EoTick</h2>";
echo "<style>body {font-family: Arial; padding: 20px;}</style>";

try {
    // Connexion à la base
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // 1. Vérifier la table users
    echo "<h3>1. Vérification de la structure</h3>";
    $tableExists = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
    
    if (!$tableExists) {
        echo "<p style='color: red;'>❌ La table 'users' n'existe pas !</p>";
        exit;
    }
    
    echo "<p>✅ Table 'users' existe</p>";
    
    // 2. Vérifier les colonnes
    $columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Colonnes de la table : " . implode(', ', $columns) . "</p>";
    
    // 3. Voir ce qui existe actuellement
    echo "<h3>2. État actuel des utilisateurs</h3>";
    $users = $pdo->query("SELECT id, username, email, role, LENGTH(password) as hash_length FROM users")->fetchAll();
    
    if (empty($users)) {
        echo "<p>Aucun utilisateur dans la base</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Longueur hash</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['username']}</td>";
            echo "<td>{$user['email']}</td>";
            echo "<td>{$user['role']}</td>";
            echo "<td>{$user['hash_length']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 4. Créer/mettre à jour l'admin
    echo "<h3>3. Création du compte administrateur</h3>";
    
    $username = 'admin';
    $password = 'admin123';
    $email = 'admin@eotick.com';
    
    // Générer un hash valide
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "<p>Hash généré (" . strlen($hash) . " caractères) :<br>";
    echo "<code style='word-wrap: break-word;'>$hash</code></p>";
    
    // Vérifier si l'admin existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $adminExists = $stmt->fetch();
    
    if ($adminExists) {
        // Mettre à jour
        $stmt = $pdo->prepare("UPDATE users SET password = ?, email = ?, role = 'admin' WHERE username = ?");
        $stmt->execute([$hash, $email, $username]);
        echo "<p style='color: green;'>✅ Compte admin mis à jour !</p>";
    } else {
        // Créer
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role, created_at) VALUES (?, ?, ?, 'admin', NOW())");
        $stmt->execute([$username, $hash, $email]);
        echo "<p style='color: green;'>✅ Compte admin créé !</p>";
    }
    
    // 5. Tester immédiatement
    echo "<h3>4. Test de vérification</h3>";
    
    // Récupérer le hash fraîchement inséré
    $stmt = $pdo->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $dbHash = $stmt->fetchColumn();
    
    echo "<p>Hash en base : " . substr($dbHash, 0, 30) . "... (" . strlen($dbHash) . " caractères)</p>";
    
    // Tester plusieurs combinaisons
    $testPasswords = [
        'admin123',  // Le bon
        'admin23',   // Ce que vous avez tapé par erreur
        '123',       // Ce que vous avez essayé
        'password',
        'admin'
    ];
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Mot de passe testé</th><th>Résultat</th></tr>";
    
    foreach ($testPasswords as $testPwd) {
        $result = password_verify($testPwd, $dbHash) ? "✅ VALIDE" : "❌ INVALIDE";
        echo "<tr><td>$testPwd</td><td>$result</td></tr>";
    }
    echo "</table>";
    
    // 6. Créer un deuxième admin de secours (md5)
    echo "<h3>5. Création d'un compte de secours (md5)</h3>";
    $backupUser = 'superadmin';
    $backupPass = 'EoTick2024!';
    $md5Hash = md5($backupPass);
    
    $stmt = $pdo->prepare("REPLACE INTO users (username, password, email, role, created_at) VALUES (?, ?, ?, 'admin', NOW())");
    $stmt->execute([$backupUser, $md5Hash, 'superadmin@eotick.com']);
    
    echo "<p>Compte de secours créé :</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> $backupUser</li>";
    echo "<li><strong>Password:</strong> $backupPass</li>";
    echo "<li><strong>Hash type:</strong> MD5</li>";
    echo "</ul>";
    
    // 7. Instructions finales
    echo "<h3>6. Instructions pour la connexion</h3>";
    echo "<div style='background: #e8f5e9; padding: 15px; border-radius: 5px;'>";
    echo "<p><strong>Utilisez ces identifiants :</strong></p>";
    echo "<ul>";
    echo "<li><strong>Option 1 :</strong> admin / admin123 (recommandé)</li>";
    echo "<li><strong>Option 2 :</strong> superadmin / EoTick2024! (secours)</li>";
    echo "</ul>";
    echo "<p><a href='admin-login.php' style='background: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Accéder à la page de connexion</a></p>";
    echo "</div>";
    
    // 8. Script de test de connexion
    echo "<h3>7. Test automatique de connexion</h3>";
    
    // Simuler la connexion
    if (password_verify('admin123', $dbHash)) {
        echo "<p style='color: green;'>✅ La vérification password_verify() fonctionne !</p>";
        
        // Tester la méthode login du AuthController
        require_once 'controllers/AuthController.php';
        $auth = new AuthController();
        
        // Test 1
        if ($auth->login('admin', 'admin123')) {
            echo "<p style='color: green;'>✅ AuthController->login() fonctionne !</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ AuthController->login() ne fonctionne pas</p>";
            echo "<p>Le problème est dans AuthController.php</p>";
        }
        
        // Test 2
        if ($auth->login('superadmin', 'EoTick2024!')) {
            echo "<p style='color: green;'>✅ Connexion superadmin fonctionne !</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ ERREUR : Le hash ne correspond pas au mot de passe !</p>";
        echo "<p>Le problème est dans la base de données.</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur de base de données : " . $e->getMessage() . "</p>";
    echo "<p>Vérifiez votre fichier config/config.php</p>";
}
?>