<?php
// index.php - Page d'accueil avec vraies images
require_once 'config/config.php';

// Récupérer les articles avec leurs images
$articles = [];
try {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM articles ORDER BY created_at DESC LIMIT 6");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    // Pas d'erreur si la table n'existe pas encore
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EoTick - Artisanat d'Exception</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Variables de couleurs - Palette Dashboard */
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
        
        /* Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Georgia', serif;
            background-color: var(--beige-clair);
            color: var(--texte-fonce);
            line-height: 1.6;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header */
        header {
            background: linear-gradient(to right, var(--marron-fonce), var(--marron-moyen));
            padding: 20px 0;
            box-shadow: 0 4px 12px rgba(139, 69, 19, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo i {
            font-size: 32px;
            color: var(--or-vieux);
            background: rgba(255, 255, 255, 0.1);
            padding: 12px;
            border-radius: 50%;
            border: 2px solid var(--marron-clair);
        }
        
        .logo-text h1 {
            color: var(--or-vieux);
            font-size: 28px;
            font-weight: bold;
        }
        
        .logo-text span {
            color: var(--beige-fonce);
            font-size: 14px;
            letter-spacing: 2px;
            display: block;
        }
        
        /* Navigation */
        nav ul {
            display: flex;
            list-style: none;
            gap: 15px;
        }
        
        nav a {
            color: var(--beige-creme);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
        
        nav a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--or-vieux);
        }
        
        .btn-admin {
            background: var(--or-vieux);
            color: var(--marron-fonce) !important;
            font-weight: bold;
        }
        
        .btn-add {
            background: var(--beige-fonce);
            color: var(--marron-fonce) !important;
            font-weight: bold;
        }
        
        /* Hero Section (Jumbotron) */
        .hero {
            background: linear-gradient(rgba(139, 69, 19, 0.8), rgba(160, 82, 45, 0.9)),
                        url('https://images.unsplash.com/photo-1562564055-71e051d33c19?ixlib=rb-4.0.3&auto=format&fit=crop&w=1600&q=80');
            background-size: cover;
            background-position: center;
            padding: 120px 0;
            text-align: center;
            color: white;
            border-bottom: 5px solid var(--or-vieux);
        }
        
        .hero h2 {
            font-size: 48px;
            color: var(--or-vieux);
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .hero p {
            font-size: 20px;
            max-width: 800px;
            margin: 0 auto 30px;
            color: var(--beige-fonce);
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .btn-hero {
            padding: 15px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .btn-hero-primary {
            background: var(--or-vieux);
            color: var(--marron-fonce);
        }
        
        .btn-hero-secondary {
            background: transparent;
            color: white;
            border-color: var(--or-vieux);
        }
        
        .btn-hero:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        /* Section Histoire */
        .histoire {
            padding: 80px 0;
            background: var(--blanc-casse);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-size: 36px;
            color: var(--marron-fonce);
            display: inline-block;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--or-vieux);
            margin-bottom: 15px;
        }
        
        .section-title p {
            color: var(--texte-clair);
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .histoire-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }
        
        .histoire-text {
            font-size: 17px;
            line-height: 1.8;
        }
        
        .histoire-text h3 {
            color: var(--marron-fonce);
            font-size: 28px;
            margin-bottom: 20px;
        }
        
        .histoire-image {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(139, 69, 19, 0.2);
            border: 5px solid white;
            height: 400px;
            background: var(--marron-clair);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }
        
        .histoire-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        
        /* Images par défaut si aucune image */
        .default-image {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--marron-clair), var(--beige-fonce));
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--texte-fonce);
            padding: 20px;
            text-align: center;
        }
        
        .default-image i {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--or-vieux);
        }
        
        .default-image small {
            font-size: 12px;
            color: var(--texte-clair);
            margin-top: 10px;
        }
        
        /* Section Produits */
        .products {
            padding: 80px 0;
            background: var(--beige-clair);
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(139, 69, 19, 0.1);
            border: 2px solid var(--marron-clair);
            transition: all 0.3s;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(139, 69, 19, 0.2);
            border-color: var(--or-vieux);
        }
        
        .product-image {
            height: 200px;
            width: 100%;
            overflow: hidden;
            background: var(--marron-clair);
            position: relative;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.1);
        }
        
        .product-info {
            padding: 20px;
        }
        
        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .product-title {
            color: var(--marron-fonce);
            font-size: 20px;
            font-weight: bold;
            flex: 1;
        }
        
        .product-price {
            color: var(--or-vieux);
            font-size: 22px;
            font-weight: bold;
            margin-left: 15px;
        }
        
        .product-date {
            color: var(--texte-clair);
            font-size: 14px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .product-description {
            color: var(--texte-clair);
            font-size: 15px;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Boutons d'action */
        .admin-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--marron-clair);
        }
        
        .action-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 14px;
        }
        
        .btn-edit {
            background: var(--beige-fonce);
            color: var(--marron-fonce);
            border: 2px solid var(--marron-clair);
        }
        
        .btn-delete {
            background: var(--beige-fonce);
            color: var(--marron-fonce);
            border: 2px solid var(--marron-clair);
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            background: var(--marron-clair);
        }
        
        /* État vide */
        .empty-state {
            text-align: center;
            padding: 60px;
            color: var(--texte-clair);
            grid-column: 1 / -1;
        }
        
        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--marron-clair);
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: var(--marron-fonce);
        }
        
        .empty-state a {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 12px 25px;
            background: var(--or-vieux);
            color: var(--marron-fonce);
            text-decoration: none;
            border-radius: 25px;
            font-weight: bold;
        }
        
        /* Footer */
        footer {
            background: linear-gradient(to right, var(--marron-fonce), var(--marron-moyen));
            color: var(--beige-creme);
            padding: 60px 0 30px;
            border-top: 5px solid var(--or-vieux);
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-section h3 {
            color: var(--or-vieux);
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid var(--marron-clair);
            padding-bottom: 10px;
        }
        
        .footer-section ul {
            list-style: none;
        }
        
        .footer-section ul li {
            margin-bottom: 10px;
        }
        
        .footer-section ul li a {
            color: var(--beige-fonce);
            text-decoration: none;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .footer-section ul li a:hover {
            color: var(--or-vieux);
        }
        
        .copyright {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--beige-fonce);
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .histoire-content {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .hero h2 {
                font-size: 36px;
            }
            
            .hero p {
                font-size: 18px;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-hero {
                width: 100%;
                max-width: 300px;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
                max-width: 400px;
                margin: 0 auto;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .hero {
                padding: 80px 0;
            }
            
            .hero h2 {
                font-size: 28px;
            }
            
            .section-title h2 {
                font-size: 28px;
            }
            
            .histoire-text h3 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-gem"></i>
                <div class="logo-text">
                    <h1>EoTick</h1>
                    <span>ARTISANAT D'EXCEPTION</span>
                </div>
            </div>
            
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                    <li><a href="#histoire"><i class="fas fa-history"></i> Histoire</a></li>
                    <li><a href="#produits"><i class="fas fa-gem"></i> Produits</a></li>
                    <li><a href="#contact"><i class="fas fa-envelope"></i> Contact</a></li>
                    <li><a href="admin-login.php?action=add" class="btn-add"><i class="fas fa-plus"></i> Ajouter</a></li>
                    <li><a href="admin-login.php" class="btn-admin"><i class="fas fa-user-shield"></i> Admin</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Hero Section (Jumbotron) -->
    <section class="hero">
        <div class="container">
            <h2>L'Artisanat dans toute sa Splendeur</h2>
            <p>Découvrez des créations uniques, fabriquées avec passion par nos artisans. Chaque pièce raconte une histoire et reflète l'excellence du savoir-faire traditionnel.</p>
            <div class="hero-buttons">
                <a href="#produits" class="btn-hero btn-hero-primary">
                    <i class="fas fa-eye"></i> Découvrir nos Créations
                </a>
                <a href="#histoire" class="btn-hero btn-hero-secondary">
                    <i class="fas fa-book-open"></i> Notre Histoire
                </a>
            </div>
        </div>
    </section>

    <!-- Section Histoire -->
    <section class="histoire" id="histoire">
        <div class="container">
            <div class="section-title">
                <h2>Notre Histoire</h2>
                <p>Une passion familiale transmise depuis trois générations</p>
            </div>
            
            <div class="histoire-content">
                <div class="histoire-text">
                    <h3>Depuis 1995 : L'Artisanat Réinventé</h3>
                    <p>Fondée par Élodie et Thierry Dubois, EoTick est née d'une passion commune pour l'artisanat traditionnel. Installés dans un petit atelier à Sarlat, en Dordogne, ils ont commencé par créer des bijoux en cuir et en bois précieux.</p>
                    
                    <p>Au fil des années, leur réputation s'est étendue au-delà des frontières régionales. Leur fils, Lucas, a rejoint l'entreprise en 2015, apportant une vision moderne tout en respectant les techniques ancestrales.</p>
                    
                    <p>Aujourd'hui, notre atelier emploie 12 artisans passionnés, chacun expert dans son domaine. Nous croyons que chaque pièce raconte une histoire et doit traverser le temps pour devenir un héritage précieux.</p>
                    
                    <p>Notre bois provient de forêts gérées durablement en France, notre cuir est tanné selon des méthodes traditionnelles, et nos métaux précieux sont issus du commerce équitable. Chez EoTick, nous prenons le temps nécessaire pour que chaque création soit parfaite.</p>
                </div>
                
                <div class="histoire-image">
                    <?php if (file_exists('images/atelier.jpg') || file_exists('images/histoire.jpg')): ?>
                        <img src="images/atelier.jpg" alt="Atelier EoTick">
                    <?php else: ?>
                        <div class="default-image">
                            <i class="fas fa-tools"></i>
                            <p>Notre atelier d'artisanat</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Produits - CORRIGÉ -->
    <section class="products" id="produits">
        <div class="container">
            <div class="section-title">
                <h2>Nos Créations</h2>
                <p>Découvrez nos dernières créations artisanales</p>
            </div>
            
            <?php if (!empty($articles)): ?>
                <div class="products-grid">
                    <?php foreach ($articles as $article): 
                        $formatted_date = date('d/m/Y', strtotime($article['created_at']));
                        
                        // CORRECTION : Définir le chemin complet de l'image
                        $image_path = '';
                        $file_exists = false;
                        
                        if (!empty($article['image_url'])) {
                            $image_path = 'uploads/' . $article['image_url'];
                            $file_exists = file_exists($image_path);
                        }
                    ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if (!empty($article['image_url']) && $file_exists): ?>
                                    <!-- CORRECTION : Ajouter "uploads/" devant l'URL -->
                                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                         alt="<?php echo htmlspecialchars($article['title']); ?>"
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    
                                    <!-- Image par défaut si l'image échoue -->
                                    <div class="default-image" style="display: none;">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <p><?php echo htmlspecialchars($article['title']); ?></p>
                                        <small>Erreur de chargement</small>
                                    </div>
                                    
                                <?php elseif (!empty($article['image_url'])): ?>
                                    <!-- Image en base mais fichier non trouvé -->
                                    <div class="default-image">
                                        <i class="fas fa-question-circle"></i>
                                        <p><?php echo htmlspecialchars($article['title']); ?></p>
                                        <small>Image non trouvée</small>
                                    </div>
                                    
                                <?php else: ?>
                                    <!-- Aucune image en base de données -->
                                    <div class="default-image">
                                        <i class="fas fa-gem"></i>
                                        <p><?php echo htmlspecialchars($article['title']); ?></p>
                                    </div>
                                    
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <div class="product-header">
                                    <h3 class="product-title"><?php echo htmlspecialchars($article['title']); ?></h3>
                                    <div class="product-price"><?php echo number_format($article['price'], 2, ',', ' '); ?> €</div>
                                </div>
                                
                                <div class="product-date">
                                    <i class="far fa-calendar-alt"></i> Publié le <?php echo $formatted_date; ?>
                                </div>
                                
                                <p class="product-description">
                                    <?php 
                                        $desc = $article['description'] ?? 'Description non disponible';
                                        echo strlen($desc) > 100 ? substr($desc, 0, 100) . '...' : $desc;
                                    ?>
                                </p>
                                
                                <!-- Boutons d'action -->
                                <div class="admin-actions">
                                    <a href="admin-login.php?action=edit&id=<?php echo $article['id']; ?>" class="action-btn btn-edit">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <a href="admin-login.php?action=delete&id=<?php echo $article['id']; ?>" 
                                       class="action-btn btn-delete"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?');">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>Aucun produit disponible</h3>
                    <p>Connectez-vous en tant qu'admin pour ajouter des produits.</p>
                    <a href="admin-login.php">
                        <i class="fas fa-sign-in-alt"></i> Se connecter
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>EoTick</h3>
                    <p>Artisanat d'exception depuis 1995. Créations uniques faites main.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Liens Rapides</h3>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-chevron-right"></i> Accueil</a></li>
                        <li><a href="#histoire"><i class="fas fa-chevron-right"></i> Notre Histoire</a></li>
                        <li><a href="#produits"><i class="fas fa-chevron-right"></i> Nos Produits</a></li>
                        <li><a href="#contact"><i class="fas fa-chevron-right"></i> Contact</a></li>
                        <li><a href="admin-login.php"><i class="fas fa-chevron-right"></i> Espace Admin</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact</h3>
                    <ul>
                        <li><i class="fas fa-map-marker-alt"></i> 123 Rue de l'Artisanat, Paris</li>
                        <li><i class="fas fa-phone"></i> 01 23 45 67 89</li>
                        <li><i class="fas fa-envelope"></i> contact@eotick.com</li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Horaires</h3>
                    <ul>
                        <li><i class="far fa-clock"></i> Lun-Ven: 9h-18h</li>
                        <li><i class="far fa-clock"></i> Sam: 10h-17h</li>
                        <li><i class="far fa-clock"></i> Dim: Fermé</li>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; <?php echo date('Y'); ?> EoTick - Artisanat d'Exception. Tous droits réservés.</p>
            </div>
        </div>
    </footer>
</body>
</html>