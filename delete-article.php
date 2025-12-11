<?php
// delete-article.php
require_once 'config/config.php';


// Récupérer l'ID de l'article depuis l'URL
$id = $_GET['id'] ?? 0;

if (!$id) {
    header('Location: admin-dashboard.php');
    exit();
}

// Vérifier si l'article existe
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        $_SESSION['error'] = 'Article non trouvé';
        header('Location: admin-dashboard.php');
        exit();
    }
} catch(Exception $e) {
    $_SESSION['error'] = 'Erreur: ' . $e->getMessage();
    header('Location: admin-dashboard.php');
    exit();
}

// Si confirmation reçue, supprimer l'article
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    
    if ($confirm === 'oui') {
        try {
            $db = getDB();
            $stmt = $db->prepare("DELETE FROM articles WHERE id = ?");
            $stmt->execute([$id]);
            
            $_SESSION['success'] = 'Produit supprimé avec succès!';
            header('Location: admin-dashboard.php');
            exit();
            
        } catch(Exception $e) {
            $_SESSION['error'] = 'Erreur lors de la suppression: ' . $e->getMessage();
            header('Location: admin-dashboard.php');
            exit();
        }
    } else {
        header('Location: admin-dashboard.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer produit - EoTick Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reprendre le style */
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
            background: var(--beige-clair);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .delete-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(139, 69, 19, 0.2);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            border: 3px solid #ffcdd2;
        }
        
        .delete-header {
            background: linear-gradient(135deg, #c62828 0%, #d32f2f 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        
        .delete-header i {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .delete-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .delete-content {
            padding: 40px 30px;
            text-align: center;
        }
        
        .warning-box {
            background: #ffebee;
            border: 2px solid #ffcdd2;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .warning-box i {
            color: #c62828;
            font-size: 32px;
            margin-bottom: 15px;
        }
        
        .warning-box h3 {
            color: #c62828;
            margin-bottom: 15px;
            font-size: 22px;
        }
        
        .article-details {
            background: var(--beige-creme);
            border: 2px solid var(--marron-clair);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: left;
        }
        
        .article-details strong {
            color: var(--marron-fonce);
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
        }
        
        .btn-confirm {
            background: linear-gradient(135deg, #c62828 0%, #d32f2f 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            justify-content: center;
        }
        
        .btn-cancel {
            background: var(--beige-fonce);
            color: var(--marron-fonce);
            border: 2px solid var(--marron-clair);
            padding: 15px 40px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            justify-content: center;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(198, 40, 40, 0.4);
        }
        
        .btn-cancel:hover {
            transform: translateY(-2px);
            background: var(--marron-clair);
        }
        
        .form-hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="delete-container">
        <div class="delete-header">
            <i class="fas fa-exclamation-triangle"></i>
            <h1>Confirmation de suppression</h1>
            <p>Cette action est irréversible</p>
        </div>
        
        <div class="delete-content">
            <div class="warning-box">
                <i class="fas fa-skull-crossbones"></i>
                <h3>ATTENTION !</h3>
                <p>Vous êtes sur le point de supprimer définitivement un produit.</p>
            </div>
            
            <?php if ($article): ?>
                <div class="article-details">
                    <p><strong>ID:</strong> #<?php echo $article['id']; ?></p>
                    <p><strong>Titre:</strong> <?php echo htmlspecialchars($article['title']); ?></p>
                    <p><strong>Prix:</strong> <?php echo number_format($article['price'], 2, ',', ' '); ?> €</p>
                    <p><strong>Date de création:</strong> <?php echo date('d/m/Y H:i', strtotime($article['created_at'])); ?></p>
                </div>
                
                <p style="margin-bottom: 25px; color: var(--texte-clair); font-size: 18px;">
                    <i class="fas fa-question-circle"></i> Êtes-vous sûr de vouloir supprimer ce produit ?
                </p>
                
                <form method="POST" action="" id="deleteForm">
                    <input type="hidden" name="confirm" id="confirmInput" value="">
                    
                    <div class="btn-group">
                        <button type="button" onclick="confirmDelete()" class="btn-confirm">
                            <i class="fas fa-trash"></i> Oui, supprimer
                        </button>
                        <a href="admin-dashboard.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Non, annuler
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function confirmDelete() {
            if (confirm('Êtes-vous ABSOLUMENT sûr ? Cette action ne peut pas être annulée !')) {
                document.getElementById('confirmInput').value = 'oui';
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>