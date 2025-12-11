<?php
// add-article.php avec UPLOAD d'image
session_start();

// Vérifier la connexion
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: admin-login.php');
    exit();
}

// VÉRIFICATION IMPORTANTE : GD est-il disponible ?
$gd_available = function_exists('imagecreatefromjpeg') && function_exists('imagejpeg');
if (!$gd_available) {
    // Afficher un warning mais continuer sans compression
    $gd_warning = '<div class="message warning" style="background: #fff3cd; border-color: #ffc107; color: #856404;">
                    <i class="fas fa-exclamation-triangle"></i> 
                    <strong>Note :</strong> L\'extension GD n\'est pas disponible. Les images seront uploadées sans compression.
                  </div>';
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

// Configuration upload
$upload_dir = __DIR__ . '/uploads/';
$display_dir = 'uploads/';

// Créer le dossier s'il n'existe pas
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$max_size = 5 * 1024 * 1024; // 5MB

$success = '';
$error = '';
$title = $description = $price = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? '';
    $image_filename = '';
    
    // Validation des champs obligatoires
    if (!empty($title) && !empty($price)) {
        
        // Gestion de l'upload d'image
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            
            // Vérifier les erreurs d'upload
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $upload_errors = [
                    1 => 'La taille dépasse upload_max_filesize',
                    2 => 'La taille dépasse MAX_FILE_SIZE spécifié dans le formulaire',
                    3 => 'Le fichier n\'a été que partiellement téléchargé',
                    4 => 'Aucun fichier n\'a été téléchargé',
                    6 => 'Dossier temporaire manquant',
                    7 => 'Échec de l\'écriture sur le disque',
                    8 => 'Une extension PHP a arrêté l\'upload'
                ];
                $error = "❌ Erreur lors de l'upload : " . ($upload_errors[$file['error']] ?? 'Erreur inconnue');
            }
            // Vérifier le type MIME
            elseif (!in_array($file['type'], $allowed_types)) {
                $error = "❌ Type de fichier non autorisé. Types acceptés : JPG, PNG, GIF, WebP";
            }
            // Vérifier la taille
            elseif ($file['size'] > $max_size) {
                $error = "❌ Fichier trop volumineux. Maximum : 5MB";
            }
            // Vérifier si c'est bien une image
            else {
                $image_info = @getimagesize($file['tmp_name']);
                if (!$image_info) {
                    $error = "❌ Le fichier n'est pas une image valide";
                } else {
                    // Générer un nom de fichier unique
                    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $image_filename = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
                    $upload_path = $upload_dir . $image_filename;
                    
                    // Déplacer le fichier uploadé
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        // VÉRIFICATION : GD est-il disponible pour la compression ?
                        if ($gd_available) {
                            // Si GD est disponible, compresser l'image
                            compressImage($upload_path, $upload_path, 75);
                        } else {
                            // Sinon, juste copier le fichier sans compression
                            $success .= ' (Image téléchargée sans compression - GD non disponible)';
                        }
                    } else {
                        $error = "❌ Erreur lors du déplacement du fichier. Vérifiez les permissions du dossier uploads.";
                    }
                }
            }
        }
        
        // Si aucune erreur, enregistrer dans la base
        if (empty($error)) {
            try {
                $db = getDB();
                $stmt = $db->prepare("INSERT INTO articles (title, description, price, image_url, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$title, $description, $price, $image_filename]);
                
                $success = '✅ Produit ajouté avec succès!';
                
                // Réinitialiser les champs
                $title = $description = $price = '';
                
            } catch(Exception $e) {
                $error = '❌ Erreur lors de l\'ajout: ' . $e->getMessage();
                // Supprimer l'image uploadée en cas d'erreur
                if (!empty($image_filename) && file_exists($upload_dir . $image_filename)) {
                    unlink($upload_dir . $image_filename);
                }
            }
        }
    } else {
        $error = '❌ Veuillez remplir le titre et le prix';
    }
}

// Fonction pour compresser les images (SEULEMENT si GD est disponible)
function compressImage($source, $destination, $quality) {
    // Vérification supplémentaire pour sécurité
    if (!function_exists('imagecreatefromjpeg')) {
        // Si GD n'est pas disponible, simplement copier le fichier
        return copy($source, $destination);
    }
    
    $info = @getimagesize($source);
    if (!$info) {
        return false;
    }
    
    // Utiliser @ pour éviter les erreurs fatales
    $image = null;
    
    switch ($info['mime']) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = @imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = @imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = @imagecreatefromgif($source);
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $image = @imagecreatefromwebp($source);
            }
            break;
    }
    
    if (!$image) {
        // Si on ne peut pas créer l'image, copier simplement le fichier
        return copy($source, $destination);
    }
    
    // Sauvegarder l'image avec @ pour éviter les erreurs
    $result = false;
    switch ($info['mime']) {
        case 'image/jpeg':
        case 'image/jpg':
            $result = @imagejpeg($image, $destination, $quality);
            break;
        case 'image/png':
            $result = @imagepng($image, $destination, 9);
            break;
        case 'image/gif':
            $result = @imagegif($image, $destination);
            break;
        case 'image/webp':
            if (function_exists('imagewebp')) {
                $result = @imagewebp($image, $destination, $quality);
            }
            break;
    }
    
    if (function_exists('imagedestroy')) {
        @imagedestroy($image);
    }
    
    return $result !== false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un produit - EoTick Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Style identique au Dashboard */
        :root {
            --marron-fonce: #8B4513;
            --marron-moyen: #A0522D;
            --marron-clair: #D2B48C;
            --beige-fonce: #F5DEB3;
            --beige-clair: #FAF0E6;
            --beige-creme: #FFF8DC;
            --or-vieux: #DAA520;
            --or-doré: #FFD700;
            --blanc-casse: #F5F5DC;
            --texte-fonce: #5D4037;
            --texte-clair: #795548;
            --shadow: 0 4px 15px rgba(139, 69, 19, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--beige-clair) 0%, var(--blanc-casse) 100%);
            min-height: 100vh;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--marron-fonce) 0%, var(--marron-moyen) 100%);
            padding: 25px 0;
            box-shadow: 0 4px 12px rgba(139, 69, 19, 0.3);
            border-bottom: 4px solid var(--or-doré);
        }
        
        .admin-header-content {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-header-content a {
            color: var(--beige-fonce);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            padding: 10px 20px;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
        }
        
        .admin-header-content a:hover {
            background: rgba(255, 255, 255, 0.2);
            color: var(--or-doré);
        }
        
        .admin-header-content .user-info {
            color: var(--beige-fonce);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 2px solid var(--marron-clair);
        }
        
        .form-title {
            color: var(--marron-fonce);
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--or-doré);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--marron-fonce);
            font-weight: bold;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .required:after {
            content: " *";
            color: #c62828;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--marron-clair);
            border-radius: 8px;
            font-size: 16px;
            font-family: 'Segoe UI', sans-serif;
            background: var(--beige-creme);
            transition: all 0.3s;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--or-doré);
            background: white;
        }
        
        /* Zone de dépôt d'image */
        .image-upload-container {
            margin-top: 15px;
        }
        
        .image-upload-box {
            border: 3px dashed var(--marron-clair);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            background: var(--beige-creme);
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .image-upload-box:hover {
            border-color: var(--or-doré);
            background: var(--beige-fonce);
        }
        
        .image-upload-box.dragover {
            border-color: var(--or-doré);
            background: var(--beige-fonce);
            transform: scale(1.02);
        }
        
        .upload-icon {
            font-size: 48px;
            color: var(--marron-clair);
            margin-bottom: 15px;
        }
        
        .upload-text h4 {
            color: var(--marron-fonce);
            margin-bottom: 10px;
        }
        
        .upload-text p {
            color: var(--texte-clair);
            margin-bottom: 15px;
        }
        
        .btn-choose {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 25px;
            background: var(--or-doré);
            color: var(--marron-fonce);
            border: none;
            border-radius: 25px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-choose:hover {
            background: var(--or-vieux);
            transform: translateY(-2px);
        }
        
        #fileInput {
            display: none;
        }
        
        /* Preview d'image */
        .image-preview-container {
            margin-top: 20px;
            display: none;
        }
        
        .image-preview {
            max-width: 100%;
            height: 250px;
            border: 2px solid var(--marron-clair);
            border-radius: 12px;
            overflow: hidden;
            background: var(--beige-creme);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .preview-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            padding: 10px;
            background: var(--beige-creme);
            border-radius: 8px;
        }
        
        .file-name {
            color: var(--texte-fonce);
            font-weight: 500;
        }
        
        .file-size {
            color: var(--texte-clair);
            font-size: 14px;
        }
        
        .btn-remove {
            padding: 6px 12px;
            background: #ffebee;
            color: #c62828;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Conseils upload */
        .upload-tips {
            background: var(--beige-creme);
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
            border-left: 4px solid var(--or-doré);
        }
        
        .upload-tips h4 {
            color: var(--marron-fonce);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .upload-tips ul {
            list-style: none;
            padding-left: 0;
        }
        
        .upload-tips li {
            margin-bottom: 8px;
            color: var(--texte-clair);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .upload-tips li i {
            color: var(--or-doré);
            min-width: 20px;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 2px solid #c8e6c9;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            border: 2px solid #ffcdd2;
        }
        
        .warning {
            background: #fff3cd;
            color: #856404;
            border: 2px solid #ffeaa7;
        }
        
        /* Boutons */
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 40px;
        }
        
        .btn-submit {
            flex: 1;
            padding: 16px;
            background: linear-gradient(135deg, var(--or-doré), var(--or-vieux));
            color: var(--marron-fonce);
            border: none;
            border-radius: 12px;
            font-size: 18px;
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
            padding: 16px;
            background: var(--beige-fonce);
            color: var(--marron-fonce);
            border: 2px solid var(--marron-clair);
            border-radius: 12px;
            font-size: 18px;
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
            background: linear-gradient(135deg, var(--or-vieux), var(--or-doré));
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(218, 165, 32, 0.3);
        }
        
        .btn-cancel:hover {
            background: var(--marron-clair);
            transform: translateY(-3px);
        }
        
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-container {
                margin: 20px;
                padding: 25px;
            }
            
            .admin-header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .image-upload-box {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header Admin -->
    <div class="admin-header">
        <div class="admin-header-content">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i> Retour a l'acceuil
            </a>
            <div class="user-info">
                <i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
            </div>
        </div>
    </div>
    
    <!-- Formulaire d'ajout -->
    <div class="form-container">
        <h1 class="form-title">
            <i class="fas fa-plus-circle"></i> Ajouter un nouveau produit
        </h1>
        
        <!-- Avertissement si GD n'est pas disponible -->
        <?php if (!$gd_available): ?>
            <div class="message warning">
                <i class="fas fa-exclamation-triangle"></i> 
                <div>
                    <strong>Note :</strong> L'extension GD n'est pas disponible sur ce serveur.
                    <br><small>Les images seront uploadées sans compression. Pour activer GD, ajoutez <code>extension=gd</code> dans php.ini</small>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <a href="add-article.php" style="margin-left: auto; font-size: 14px; color: #2e7d32;">
                    <i class="fas fa-plus"></i> Ajouter un autre
                </a>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="productForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title" class="required">
                    <i class="fas fa-heading"></i> Titre du produit
                </label>
                <input type="text" id="title" name="title" class="form-control" 
                       value="<?php echo htmlspecialchars($title); ?>" 
                       placeholder="Ex: Bracelet en cuir artisanal" required>
            </div>
            
            <div class="form-group">
                <label for="description">
                    <i class="fas fa-align-left"></i> Description
                </label>
                <textarea id="description" name="description" class="form-control" 
                          placeholder="Décrivez votre produit en détail..."><?php echo htmlspecialchars($description); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="price" class="required">
                    <i class="fas fa-euro-sign"></i> Prix (€)
                </label>
                <input type="number" id="price" name="price" step="0.01" min="0" class="form-control" 
                       value="<?php echo htmlspecialchars($price); ?>" 
                       placeholder="Ex: 49.99" required>
            </div>
            
            <div class="form-group">
                <label>
                    <i class="fas fa-image"></i> Image du produit
                    <?php if (!$gd_available): ?>
                        <small style="color: #856404; margin-left: 10px;">
                            <i class="fas fa-exclamation-triangle"></i> Sans compression
                        </small>
                    <?php endif; ?>
                </label>
                
                <!-- Zone de dépôt d'image -->
                <div class="image-upload-container">
                    <div class="image-upload-box" id="dropZone">
                        <div class="upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="upload-text">
                            <h4>Glissez-déposez votre image ici</h4>
                            <p>ou</p>
                            <button type="button" class="btn-choose" onclick="document.getElementById('fileInput').click()">
                                <i class="fas fa-folder-open"></i> Choisir un fichier
                            </button>
                            <p style="margin-top: 15px; font-size: 14px;">
                                Formats acceptés : JPG, PNG, GIF, WebP<br>
                                Taille max : 5 MB
                            </p>
                        </div>
                    </div>
                    
                    <input type="file" id="fileInput" name="image" accept="image/*" style="display: none;">
                    
                    <!-- Preview d'image -->
                    <div class="image-preview-container" id="previewContainer">
                        <div class="image-preview">
                            <img id="previewImage" src="" alt="Aperçu">
                        </div>
                        <div class="preview-info">
                            <div>
                                <div class="file-name" id="fileName"></div>
                                <div class="file-size" id="fileSize"></div>
                            </div>
                            <button type="button" class="btn-remove" onclick="removeImage()">
                                <i class="fas fa-times"></i> Retirer
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Conseils upload -->
                <div class="upload-tips">
                    <h4><i class="fas fa-lightbulb"></i> Conseils pour les images</h4>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Taille recommandée : 600x400 pixels</li>
                        <li><i class="fas fa-check-circle"></i> Format idéal : JPG ou PNG</li>
                        <li><i class="fas fa-check-circle"></i> Images claires et bien cadrées</li>
                        <li><i class="fas fa-check-circle"></i> Évitez les images floues ou trop petites</li>
                        <?php if (!$gd_available): ?>
                            <li><i class="fas fa-info-circle"></i> <strong>Note :</strong> Compression désactivée (GD non disponible)</li>
                        <?php else: ?>
                            <li><i class="fas fa-check-circle"></i> Compression automatique activée</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fas fa-save"></i> Enregistrer le produit
                </button>
                <a href="admin-dashboard.php" class="btn-cancel">
                    <i class="fas fa-times"></i> Annuler
                </a>
            </div>
        </form>
    </div>
    
    <script>
        // Éléments DOM
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const submitBtn = document.getElementById('submitBtn');
        
        // Drag & Drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            dropZone.classList.add('dragover');
        }
        
        function unhighlight() {
            dropZone.classList.remove('dragover');
        }
        
        // Gérer le drop
        dropZone.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                handleFiles(files);
            }
        }
        
        // Gérer la sélection de fichier
        fileInput.addEventListener('change', function() {
            handleFiles(this.files);
        });
        
        function handleFiles(files) {
            const file = files[0];
            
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
        
        // Réinitialiser le formulaire après succès
        <?php if ($success): ?>
            setTimeout(() => {
                document.getElementById('productForm').reset();
                removeImage();
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer le produit';
            }, 100);
        <?php endif; ?>
        
        // Permettre de cliquer sur toute la zone de dépôt
        dropZone.addEventListener('click', () => {
            fileInput.click();
        });
    </script>
</body>
</html>