<?php
// admin-login.php - VERSION AUTONOME COMPLÈTE
session_start();

// DÉFINIR TOUTES LES FONCTIONS ICI MÊME
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectAfterLogin($action, $id) {
    // Gérer le cas "add" séparément (pas d'ID nécessaire)
    if ($action === 'add') {
        header('Location: add-article.php');
        exit();
    }
    
    // Gérer edit et delete (avec ID)
    if (($action === 'edit' || $action === 'delete') && $id > 0) {
        if ($action === 'edit') {
            header('Location: edit-article.php?id=' . $id);
        } else {
            header('Location: delete-article.php?id=' . $id);
        }
        exit();
    }
    
    // Redirection par défaut
    $redirect = $_SESSION['redirect_url'] ?? 'admin-dashboard.php';
    unset($_SESSION['redirect_url']);
    header('Location: ' . $redirect);
    exit();
}

$error = '';

// Récupérer l'action et l'ID depuis l'URL
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Si déjà connecté, rediriger vers la page appropriée
if (isLoggedIn()) {
    redirectAfterLogin($action, $id);
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Vérification simple
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'admin';
        
        redirectAfterLogin($action, $id);
    } else {
        $error = 'Identifiants incorrects (admin / admin123)';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Admin - EoTick</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* STYLES COMPLETS */
        :root {
            --marron-fonce: #8B4513;
            --marron-moyen: #A0522D;
            --marron-clair: #D2B48C;
            --beige-fonce: #F5DEB3;
            --beige-clair: #FAF0E6;
            --beige-creme: #FFF8DC;
            --or-vieux: #DAA520;
            --blanc-casse: #F5F5DC;
            --texte-fonce: #5D4037;
            --texte-clair: #795548;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Georgia', serif;
            background: linear-gradient(135deg, var(--beige-clair) 0%, var(--beige-fonce) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(139, 69, 19, 0.2);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
            border: 3px solid var(--marron-clair);
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--marron-fonce) 0%, var(--marron-moyen) 100%);
            padding: 40px 30px;
            text-align: center;
            color: var(--or-vieux);
        }
        
        /* ICÔNE SANS CERCLE */
        .login-header i {
            font-size: 50px;
            margin-bottom: 20px;
            color: var(--or-vieux);
            /* SUPPRIMÉ: background, padding, border-radius, border */
        }
        
        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: var(--beige-fonce);
            font-size: 14px;
        }
        
        .login-form {
            padding: 40px 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--marron-fonce);
            font-weight: bold;
        }
        
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--marron-clair);
            border-radius: 10px;
            font-size: 16px;
            font-family: 'Georgia', serif;
            background: var(--beige-creme);
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--or-vieux);
            background: white;
        }
        
        .btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--or-vieux) 0%, #B8860B 100%);
            color: var(--marron-fonce);
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(218, 165, 32, 0.4);
        }
        
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 2px solid #ffcdd2;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .back-home {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-home a {
            color: var(--marron-moyen);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: color 0.3s;
        }
        
        .back-home a:hover {
            color: var(--or-vieux);
        }
        
        .credentials-info {
            background: var(--beige-creme);
            border: 2px dashed var(--marron-clair);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: var(--texte-clair);
        }
        
        /* Indication d'action dans le header - SANS CADRE BLEU */
        .action-indicator {
            margin-top: 15px;
            font-size: 14px;
            color: var(--beige-fonce);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        /* Suppression du cadre bleu */
        .action-message {
            display: none; /* CACHÉ */
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <!-- ICÔNE SANS CERCLE -->
            <i class="fas fa-user-shield"></i>
            <h1>Espace Admin</h1>
            <p>Connectez-vous pour gérer les produits</p>
            
            <?php if ($action === 'add'): ?>
                <div class="action-indicator">
                    <i class="fas fa-plus"></i> Ajout de produit
                </div>
            <?php elseif ($action === 'edit' && $id > 0): ?>
                <div class="action-indicator">
                    <i class="fas fa-edit"></i> Modification de produit #<?php echo $id; ?>
                </div>
            <?php elseif ($action === 'delete' && $id > 0): ?>
                <div class="action-indicator">
                    <i class="fas fa-trash"></i> Suppression de produit #<?php echo $id; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="login-form">
            <!-- SUPPRIMÉ: Cadre bleu action-message -->
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" class="form-control" required 
                           placeholder="admin">
                </div>
                
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Mot de passe</label>
                    <input type="password" id="password" name="password" class="form-control" required 
                           placeholder="admin123">
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>
            
            <div class="credentials-info">
                <i class="fas fa-info-circle"></i>
                Identifiants par défaut : <strong>admin</strong> / <strong>admin123</strong>
            </div>
            
            <div class="back-home">
                <a href="index.php">
                    <i class="fas fa-arrow-left"></i> Retour à l'accueil
                </a>
            </div>
        </div>
    </div>
</body>
</html>