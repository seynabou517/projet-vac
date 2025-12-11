<?php
// edit-article.php avec UPLOAD d'image
session_start();

// Vérifier la connexion
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: admin-login.php');
    exit();
}

// Connexion à la base de données
function getDB() {
    try {
        $db = new PDO('mysql:host=localhost;dbname=eotick_db;charset=utf8', 'root', '');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $db;
    } catch(PDOException $e) {
        die("Erreur de connexion : " . $e->getMessage());
    }
}

// Configuration upload - CHEMIN ABSOLU RECOMMANDÉ
$upload_dir = __DIR__ . '/uploads/';  // Chemin ABSOLU
$display_dir = 'uploads/';  // Chemin RELATIF pour l'affichage

// Créer le dossier s'il n'existe pas
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$max_size = 5 * 1024 * 1024; // 5MB

$success = '';
$error = '';
$article = null;

// Vérifier si GD est disponible avec support JPEG
$gd_available = function_exists('imagecreatefromjpeg') && function_exists('imagejpeg');
if (!$gd_available) {
    $error .= '<br><small style="color:orange;"><i class="fas fa-exclamation-triangle"></i> GD n\'est pas disponible. Les images ne seront pas compressées.</small>';
}

// Récupérer l'ID de l'article
$id = $_GET['id'] ?? 0;

if (!$id) {
    header('Location: admin-dashboard.php');
    exit();
}

// Récupérer l'article
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        header('Location: admin-dashboard.php');
        exit();
    }
} catch(Exception $e) {
    $error = 'Erreur: ' . $e->getMessage();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $article) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? '';
    $delete_image = isset($_POST['delete_image']) ? true : false;
    
    $image_filename = $article['image_url']; // Garder l'image actuelle par défaut
    
    // Validation
    if (!empty($title) && !empty($price)) {
        
        // Gestion de la suppression d'image
        if ($delete_image && !empty($article['image_url'])) {
            $old_image_path = $upload_dir . $article['image_url'];
            if (file_exists($old_image_path)) {
                unlink($old_image_path);
            }
            $image_filename = '';
        }
        
        // Gestion de l'upload d'une nouvelle image
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            
            // Vérifications
            if ($file['error'] === UPLOAD_ERR_OK) {
                if (in_array($file['type'], $allowed_types) && 
                    $file['size'] <= $max_size && 
                    @getimagesize($file['tmp_name'])) {
                    
                    // Supprimer l'ancienne image si elle existe
                    if (!empty($article['image_url'])) {
                        $old_image_path = $upload_dir . $article['image_url'];
                        if (file_exists($old_image_path)) {
                            unlink($old_image_path);
                        }
                    }
                    
                    // Générer un nouveau nom de fichier
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $image_filename = uniqid('product_', true) . '.' . $extension;
                    $upload_path = $upload_dir . $image_filename;
                    
                    // Déplacer le fichier
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        // Vérifier que le fichier a bien été créé
                        if (file_exists($upload_path)) {
                            // Compresser l'image UNIQUEMENT si GD est disponible
                            if ($gd_available) {
                                compressImage($upload_path, $upload_path, 75);
                            } else {
                                $success .= '<br><small style="color:orange;"><i class="fas fa-info-circle"></i> Image téléchargée sans compression (GD non disponible)</small>';
                            }
                        } else {
                            $error = '❌ Erreur : Le fichier n\'a pas été créé. Vérifiez les permissions du dossier uploads.';
                        }
                    } else {
                        $error = '❌ Erreur lors du déplacement du fichier. Vérifiez les permissions.';
                    }
                } else {
                    $error = '❌ Fichier invalide. Vérifiez le type et la taille (max 5MB).';
                }
            } else {
                $error = '❌ Erreur lors de l\'upload : ' . getUploadError($file['error']);
            }
        }
        
        // Mettre à jour la base de données
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE articles SET title = ?, description = ?, price = ?, image_url = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$title, $description, $price, $image_filename, $id]);
            
            $success = '✅ Produit modifié avec succès!';
            
            // Mettre à jour l'objet article
            $article['title'] = $title;
            $article['description'] = $description;
            $article['price'] = $price;
            $article['image_url'] = $image_filename;
            
        } catch(Exception $e) {
            $error = '❌ Erreur lors de la modification: ' . $e->getMessage();
        }
    } else {
        $error = '❌ Veuillez remplir le titre et le prix';
    }
}

// Fonction pour les erreurs d'upload
function getUploadError($error_code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale autorisée par le serveur.',
        UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée par le formulaire.',
        UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement téléchargé.',
        UPLOAD_ERR_NO_FILE => 'Aucun fichier n\'a été téléchargé.',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
        UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque.',
        UPLOAD_ERR_EXTENSION => 'Une extension PHP a arrêté l\'upload du fichier.'
    ];
    return $errors[$error_code] ?? 'Erreur inconnue';
}

// Fonction pour compresser les images (UNIQUEMENT si GD est disponible)
function compressImage($source, $destination, $quality) {
    // Vérifier si GD est disponible
    if (!function_exists('imagecreatefromjpeg')) {
        return false; // GD non disponible
    }
    
    $info = @getimagesize($source);
    if (!$info) {
        return false;
    }
    
    $image = null;
    
    switch ($info['mime']) {
        case 'image/jpeg':
            if (function_exists('imagecreatefromjpeg')) {
                $image = @imagecreatefromjpeg($source);
            }
            break;
        case 'image/png':
            if (function_exists('imagecreatefrompng')) {
                $image = @imagecreatefrompng($source);
            }
            break;
        case 'image/gif':
            if (function_exists('imagecreatefromgif')) {
                $image = @imagecreatefromgif($source);
            }
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $image = @imagecreatefromwebp($source);
            }
            break;
    }
    
    if (!$image) {
        return false; // Impossible de créer l'image
    }
    
    // Sauvegarder selon le format
    switch ($info['mime']) {
        case 'image/jpeg':
            if (function_exists('imagejpeg')) {
                imagejpeg($image, $destination, $quality);
            }
            break;
        case 'image/png':
            if (function_exists('imagepng')) {
                imagepng($image, $destination, 9);
            }
            break;
        case 'image/gif':
            if (function_exists('imagegif')) {
                imagegif($image, $destination);
            }
            break;
        case 'image/webp':
            if (function_exists('imagewebp')) {
                imagewebp($image, $destination, $quality);
            }
            break;
    }
    
    if (function_exists('imagedestroy')) {
        imagedestroy($image);
    }
    
    return true;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier produit - EoTick Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* STYLE MARRON/BEIGE - identique à add-article.php */
        :root {
            --primary-brown: #8B4513;      /* Marron principal */
            --dark-brown: #5D4037;         /* Marron foncé */
            --medium-brown: #A0522D;       /* Marron moyen */
            --light-brown: #D2B48C;        /* Marron clair/beige */
            --cream: #FAF0E6;              /* Crème */
            --beige: #F5F5DC;              /* Beige */
            --light-beige: #FFF8DC;        /* Beige clair */
            --gold: #DAA520;               /* Or */
            --light-gold: #FFD700;         /* Or clair */
            --error-red: #dc3545;          /* Rouge erreur */
            --success-green: #28a745;      /* Vert succès */
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--cream);
            color: var(--dark-brown);
            line-height: 1.6;
        }
        
        /* Header */
        .admin-header {
            background: linear-gradient(135deg, var(--primary-brown) 0%, var(--medium-brown) 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 4px 12px rgba(139, 69, 19, 0.3);
            border-bottom: 3px solid var(--gold);
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .back-link {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            transition: all 0.3s;
        }
        
        .back-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(-5px);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        
        /* Container principal */
        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        /* Carte formulaire */
        .form-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(139, 69, 19, 0.15);
            border: 1px solid var(--light-brown);
            overflow: hidden;
        }
        
        /* En-tête carte */
        .card-header {
            background: linear-gradient(135deg, var(--primary-brown) 0%, var(--medium-brown) 100%);
            color: white;
            padding: 25px 30px;
            border-bottom: 3px solid var(--gold);
        }
        
        .card-title {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .product-id {
            background: var(--gold);
            color: var(--dark-brown);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-left: auto;
        }
        
        /* Corps carte */
        .card-body {
            padding: 30px;
        }
        
        /* Info produit */
        .product-info {
            background: var(--light-beige);
            border: 1px solid var(--light-brown);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-item i {
            color: var(--gold);
            font-size: 1.2rem;
        }
        
        /* Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: var(--success-green);
        }
        
        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: var(--error-red);
        }
        
        .alert-warning {
            background-color: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: #856404;
        }
        
        /* Image actuelle */
        .current-image-section {
            background: var(--light-beige);
            border: 2px solid var(--light-brown);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .section-title {
            color: var(--primary-brown);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.2rem;
        }
        
        .current-image-container {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .current-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 3px solid var(--light-brown);
            object-fit: contain;
            background-color: white;
        }
        
        .no-image-box {
            width: 200px;
            height: 150px;
            background: var(--beige);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--medium-brown);
            margin: 0 auto;
        }
        
        .no-image-box i {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: var(--light-brown);
        }
        
        .image-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .btn-action {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 0.95rem;
        }
        
        .btn-change {
            background: var(--gold);
            color: var(--dark-brown);
        }
        
        .btn-delete {
            background: #ffebee;
            color: var(--error-red);
            border: 1px solid #ffcdd2;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .delete-checkbox {
            margin-top: 15px;
            padding: 15px;
            background: #fff8f8;
            border-radius: 8px;
            border: 1px dashed #ffcdd2;
        }
        
        .delete-checkbox label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--error-red);
            cursor: pointer;
        }
        
        /* Zone upload */
        .upload-section {
            margin: 25px 0;
        }
        
        .upload-box {
            border: 3px dashed var(--light-brown);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            background: var(--light-beige);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-box:hover {
            border-color: var(--gold);
            background: var(--beige);
        }
        
        .upload-box.dragover {
            border-color: var(--gold);
            background: var(--beige);
            transform: scale(1.02);
        }
        
        .upload-icon {
            font-size: 3rem;
            color: var(--light-brown);
            margin-bottom: 15px;
        }
        
        .upload-text h4 {
            color: var(--primary-brown);
            margin-bottom: 10px;
        }
        
        .upload-text p {
            color: var(--medium-brown);
            margin-bottom: 15px;
        }
        
        .btn-upload {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            background: var(--gold);
            color: var(--dark-brown);
            border: none;
            border-radius: 25px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-upload:hover {
            background: var(--light-gold);
            transform: translateY(-2px);
        }
        
        /* Preview */
        .preview-container {
            margin-top: 20px;
            display: none;
        }
        
        .image-preview {
            max-width: 100%;
            height: 250px;
            border: 2px solid var(--light-brown);
            border-radius: 12px;
            overflow: hidden;
            background: var(--light-beige);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .preview-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            padding: 12px 15px;
            background: var(--beige);
            border-radius: 8px;
            border: 1px solid var(--light-brown);
        }
        
        .file-name {
            font-weight: 500;
            color: var(--primary-brown);
        }
        
        .file-size {
            color: var(--medium-brown);
            font-size: 0.9rem;
        }
        
        .btn-remove {
            padding: 8px 15px;
            background: #ffebee;
            color: var(--error-red);
            border: 1px solid #ffcdd2;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }
        
        .btn-remove:hover {
            background: #ffcdd2;
        }
        
        /* Champs formulaire */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-brown);
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-label.required:after {
            content: " *";
            color: var(--error-red);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--light-brown);
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            background: var(--light-beige);
            color: var(--dark-brown);
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--gold);
            background: white;
            box-shadow: 0 0 0 3px rgba(218, 165, 32, 0.2);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        /* Conseils */
        .tips-box {
            background: var(--light-beige);
            padding: 25px;
            border-radius: 12px;
            margin: 25px 0;
            border-left: 4px solid var(--gold);
        }
        
        .tips-title {
            color: var(--primary-brown);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tips-list {
            list-style: none;
        }
        
        .tips-list li {
            margin-bottom: 10px;
            color: var(--medium-brown);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tips-list li i {
            color: var(--gold);
            min-width: 20px;
        }
        
        /* Boutons formulaire */
        .form-actions {
            display: flex;
            gap: 20px;
            margin-top: 40px;
        }
        
        .btn-submit {
            flex: 1;
            padding: 18px;
            background: linear-gradient(135deg, var(--gold) 0%, var(--light-gold) 100%);
            color: var(--dark-brown);
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        
        .btn-cancel {
            flex: 1;
            padding: 18px;
            background: transparent;
            color: var(--primary-brown);
            border: 2px solid var(--light-brown);
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-submit:hover {
            background: linear-gradient(135deg, var(--light-gold) 0%, var(--gold) 100%);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(218, 165, 32, 0.3);
        }
        
        .btn-cancel:hover {
            background: var(--light-beige);
            border-color: var(--gold);
            transform: translateY(-3px);
        }
        
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
                padding: 0 15px;
            }
            
            .header-container {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .image-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-action {
                width: 100%;
                max-width: 250px;
                justify-content: center;
            }
            
            .current-image {
                max-width: 100%;
            }
            
            .upload-box {
                padding: 30px 20px;
            }
            
            .product-info {
                grid-template-columns: 1fr;
            }
        }
        
        /* Spinner */
        .fa-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Header Admin -->
    <header class="admin-header">
        <div class="header-container">
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Retour a l'acceuil
            </a>
            <div class="user-info">
                <i class="fas fa-user-shield"></i>
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
        </div>
    </header>
    
    <!-- Contenu principal -->
    <main class="container">
        <div class="form-card">
            <!-- En-tête -->
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-edit"></i>
                    Modifier le produit
                    <span class="product-id">ID: #<?php echo htmlspecialchars($article['id']); ?></span>
                </div>
                <p>Modifiez les informations de votre produit</p>
            </div>
            
            <!-- Corps -->
            <div class="card-body">
                <?php if ($article): ?>
                    <!-- Avertissement GD -->
                    <?php if (!$gd_available): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>GD non disponible :</strong> L'extension GD n'est pas activée.
                                <br><small>Les images ne seront pas compressées. Activez GD dans php.ini pour activer la compression.</small>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Informations produit -->
                    <div class="product-info">
                        <div class="info-item">
                            <i class="far fa-calendar-alt"></i>
                            <div>
                                <strong>Créé le :</strong><br>
                                <?php echo date('d/m/Y à H:i', strtotime($article['created_at'])); ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-history"></i>
                            <div>
                                <strong>Dernière modification :</strong><br>
                                <?php echo date('d/m/Y à H:i', strtotime($article['updated_at'])); ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Messages -->
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Formulaire -->
                    <form method="POST" action="" id="productForm" enctype="multipart/form-data">
                        <!-- Image actuelle -->
                        <div class="current-image-section">
                            <h3 class="section-title">
                                <i class="fas fa-image"></i>
                                Image actuelle
                            </h3>
                            
                            <?php if (!empty($article['image_url'])): 
                                $image_path = $upload_dir . $article['image_url'];
                                $display_path = $display_dir . $article['image_url'];
                            ?>
                                <?php if (file_exists($image_path)): ?>
                                    <div class="current-image-container">
                                        <img src="<?php echo $display_path; ?>" 
                                             alt="Image actuelle" 
                                             class="current-image"
                                             onerror="this.onerror=null; this.style.display='none'; document.getElementById('noImage').style.display='flex';">
                                    </div>
                                <?php endif; ?>
                                
                                <div id="noImage" class="no-image-box" style="<?php echo file_exists($image_path) ? 'display: none;' : 'display: flex;'; ?>">
                                    <i class="fas fa-image"></i>
                                    <p>Image non disponible</p>
                                    <small style="font-size: 0.8rem; margin-top: 5px;">
                                        Chemin: <?php echo htmlspecialchars($article['image_url']); ?>
                                    </small>
                                </div>
                                
                                <div class="image-actions">
                                    <button type="button" class="btn-action btn-change" onclick="showUploadBox()">
                                        <i class="fas fa-exchange-alt"></i>
                                        Changer l'image
                                    </button>
                                    <button type="button" class="btn-action btn-delete" onclick="confirmDeleteImage()">
                                        <i class="fas fa-trash"></i>
                                        Supprimer l'image
                                    </button>
                                </div>
                                
                                <div class="delete-checkbox" id="deleteCheckbox" style="display: none;">
                                    <label>
                                        <input type="checkbox" name="delete_image" value="1">
                                        <i class="fas fa-exclamation-circle"></i>
                                        Cochez pour confirmer la suppression de l'image actuelle
                                    </label>
                                </div>
                                
                            <?php else: ?>
                                <div class="no-image-box">
                                    <i class="fas fa-image"></i>
                                    <p>Aucune image actuellement</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Zone upload (cachée par défaut) -->
                        <div class="upload-section" id="uploadContainer" style="<?php echo empty($article['image_url']) ? '' : 'display: none;' ?>">
                            <div class="upload-box" id="dropZone">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="upload-text">
                                    <h4>Glissez-déposez votre image ici</h4>
                                    <p>ou</p>
                                    <button type="button" class="btn-upload" onclick="document.getElementById('fileInput').click()">
                                        <i class="fas fa-folder-open"></i>
                                        Choisir un fichier
                                    </button>
                                    <p style="margin-top: 15px; font-size: 0.9rem; color: var(--medium-brown);">
                                        Formats : JPG, PNG, GIF, WebP • Taille max : 5 MB
                                    </p>
                                </div>
                            </div>
                            
                            <input type="file" id="fileInput" name="image" accept="image/*" style="display: none;">
                            
                            <!-- Preview -->
                            <div class="preview-container" id="previewContainer">
                                <div class="image-preview">
                                    <img id="previewImage" src="" alt="Aperçu" class="preview-image">
                                </div>
                                <div class="preview-info">
                                    <div>
                                        <div class="file-name" id="fileName"></div>
                                        <div class="file-size" id="fileSize"></div>
                                    </div>
                                    <button type="button" class="btn-remove" onclick="removeImage()">
                                        <i class="fas fa-times"></i>
                                        Retirer
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Champs texte -->
                        <div class="form-group">
                            <label for="title" class="form-label required">
                                <i class="fas fa-heading"></i>
                                Titre du produit
                            </label>
                            <input type="text" id="title" name="title" class="form-control" 
                                   value="<?php echo htmlspecialchars($article['title']); ?>" 
                                   placeholder="Ex: Bracelet en cuir artisanal" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="form-label">
                                <i class="fas fa-align-left"></i>
                                Description
                            </label>
                            <textarea id="description" name="description" class="form-control" 
                                      placeholder="Décrivez votre produit en détail..."><?php echo htmlspecialchars($article['description']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="price" class="form-label required">
                                <i class="fas fa-euro-sign"></i>
                                Prix (€)
                            </label>
                            <input type="number" id="price" name="price" step="0.01" min="0" class="form-control" 
                                   value="<?php echo htmlspecialchars($article['price']); ?>" 
                                   placeholder="Ex: 49.99" required>
                        </div>
                        
                        <!-- Conseils -->
                        <div class="tips-box">
                            <h4 class="tips-title">
                                <i class="fas fa-lightbulb"></i>
                                Conseils pour les images
                            </h4>
                            <ul class="tips-list">
                                <li><i class="fas fa-check"></i> Taille recommandée : 600x400 pixels</li>
                                <li><i class="fas fa-check"></i> Format idéal : JPG ou PNG</li>
                                <li><i class="fas fa-check"></i> Images claires et bien cadrées</li>
                                <li><i class="fas fa-check"></i> Évitez les images floues ou trop petites</li>
                                <?php if (!$gd_available): ?>
                                    <li><i class="fas fa-exclamation-triangle"></i> <strong>Note :</strong> Compression désactivée (GD non disponible)</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <!-- Boutons -->
                        <div class="form-actions">
                            <button type="submit" class="btn-submit" id="submitBtn">
                                <i class="fas fa-save"></i>
                                Enregistrer les modifications
                            </button>
                            <a href="admin-dashboard.php" class="btn-cancel">
                                <i class="fas fa-times"></i>
                                Annuler
                            </a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        Produit non trouvé
                    </div>
                    <div style="text-align: center; margin-top: 30px;">
                        <a href="admin-dashboard.php" class="btn-cancel" style="display: inline-flex; max-width: 300px;">
                            <i class="fas fa-arrow-left"></i>
                            Retour au Dashboard
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <script>
        // Fonctions pour la gestion des images
        function showUploadBox() {
            document.getElementById('uploadContainer').style.display = 'block';
            document.getElementById('deleteCheckbox').style.display = 'none';
        }
        
        function confirmDeleteImage() {
            if (confirm('Êtes-vous sûr de vouloir supprimer l\'image actuelle ? Cette action est irréversible.')) {
                document.getElementById('deleteCheckbox').style.display = 'block';
                document.getElementById('uploadContainer').style.display = 'block';
            }
        }
        
        // Drag & Drop
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const submitBtn = document.getElementById('submitBtn');
        
        // Prévenir les comportements par défaut
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        // Surligner la zone de dépôt
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => dropZone.classList.add('dragover'), false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => dropZone.classList.remove('dragover'), false);
        });
        
        // Gérer le dépôt de fichier
        dropZone.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const files = e.dataTransfer.files;
            if (files.length) {
                handleFiles(files);
            }
        }
        
        // Gérer la sélection via bouton
        fileInput.addEventListener('change', function() {
            handleFiles(this.files);
        });
        
        function handleFiles(files) {
            const file = files[0];
            
            // Validation
            if (!file.type.match('image.*')) {
                alert('Veuillez sélectionner une image valide (JPG, PNG, GIF, WebP)');
                return;
            }
            
            if (file.size > 5 * 1024 * 1024) {
                alert('L\'image est trop volumineuse. Maximum 5MB');
                return;
            }
            
            // Afficher l'aperçu
            const reader = new FileReader();
            
            reader.onload = function(e) {
                previewImage.src = e.target.result;
                previewContainer.style.display = 'block';
                dropZone.style.display = 'none';
                
                // Afficher les infos du fichier
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);
            };
            
            reader.readAsDataURL(file);
        }
        
        function removeImage() {
            fileInput.value = '';
            previewContainer.style.display = 'none';
            dropZone.style.display = 'block';
        }
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
        
        // Permettre de cliquer sur toute la zone de dépôt
        dropZone.addEventListener('click', () => {
            fileInput.click();
        });
        
        // Validation du formulaire
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const price = document.getElementById('price').value;
            
            if (!title) {
                e.preventDefault();
                alert('Veuillez saisir un titre pour le produit');
                document.getElementById('title').focus();
                return false;
            }
            
            if (!price || parseFloat(price) <= 0) {
                e.preventDefault();
                alert('Veuillez saisir un prix valide (supérieur à 0)');
                document.getElementById('price').focus();
                return false;
            }
            
            // Désactiver le bouton pendant l'envoi
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
            
            return true;
        });
        
        // Réinitialiser l'état du bouton après envoi
        <?php if ($success): ?>
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer les modifications';
            }, 100);
        <?php endif; ?>
    </script>
</body>
</html>