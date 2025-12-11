<?php
// admin-dashboard.php - Version améliorée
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

// Récupérer les articles
try {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM articles ORDER BY created_at DESC");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques
    $total_articles = count($articles);
    $total_value = 0;
    foreach ($articles as $article) {
        $total_value += $article['price'];
    }
    
    // Articles récents (7 derniers jours)
    $recent_articles = 0;
    $one_week_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
    foreach ($articles as $article) {
        if ($article['created_at'] >= $one_week_ago) {
            $recent_articles++;
        }
    }
    
} catch(Exception $e) {
    $articles = [];
    $total_articles = 0;
    $total_value = 0;
    $recent_articles = 0;
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Admin - EoTick</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Palette Dashboard améliorée */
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
            --shadow-light: 0 4px 12px rgba(139, 69, 19, 0.1);
            --shadow-medium: 0 8px 24px rgba(139, 69, 19, 0.15);
            --shadow-heavy: 0 12px 32px rgba(139, 69, 19, 0.2);
            --transition: all 0.3s ease;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--beige-clair) 0%, var(--blanc-casse) 100%);
            color: var(--texte-fonce);
            min-height: 100vh;
        }
        
        /* Header Dashboard */
        .dashboard-header {
            background: linear-gradient(135deg, var(--marron-fonce) 0%, var(--marron-moyen) 100%);
            padding: 25px 0;
            box-shadow: var(--shadow-medium);
            border-bottom: 4px solid var(--or-doré);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .welcome-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--or-doré), var(--or-vieux));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid var(--beige-fonce);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        .user-avatar i {
            font-size: 28px;
            color: var(--marron-fonce);
        }
        
        .user-info h2 {
            color: var(--or-doré);
            font-size: 24px;
            margin-bottom: 5px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }
        
        .user-info p {
            color: var(--beige-fonce);
            font-size: 14px;
            opacity: 0.9;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
        }
        
        .header-btn {
            padding: 12px 28px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .btn-add {
            background: linear-gradient(135deg, var(--or-doré), var(--or-vieux));
            color: var(--marron-fonce);
            box-shadow: 0 4px 15px rgba(218, 165, 32, 0.3);
        }
        
        .btn-logout {
            background: rgba(255, 255, 255, 0.15);
            color: var(--beige-fonce);
            border-color: var(--or-doré);
            backdrop-filter: blur(5px);
        }
        
        .header-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }
        
        .btn-add:hover {
            background: linear-gradient(135deg, var(--or-vieux), var(--or-doré));
        }
        
        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.25);
            color: var(--or-doré);
        }
        
        /* Contenu principal */
        .dashboard-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 30px;
        }
        
        .dashboard-title {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--or-doré);
        }
        
        .dashboard-title h1 {
            color: var(--marron-fonce);
            font-size: 36px;
            font-weight: 700;
        }
        
        .dashboard-title i {
            color: var(--or-doré);
            font-size: 32px;
            background: linear-gradient(135deg, var(--marron-clair), var(--beige-fonce));
            padding: 15px;
            border-radius: 50%;
            border: 3px solid var(--or-doré);
        }
        
        /* Cartes de statistiques */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, white 0%, var(--beige-creme) 100%);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-light);
            border: 2px solid var(--marron-clair);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--marron-fonce), var(--or-doré));
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-heavy);
            border-color: var(--or-doré);
        }
        
        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--marron-clair), var(--beige-fonce));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid var(--or-doré);
        }
        
        .stat-icon i {
            font-size: 28px;
            color: var(--marron-fonce);
        }
        
        .stat-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .trend-up {
            background: rgba(46, 125, 50, 0.1);
            color: #2e7d32;
        }
        
        .trend-down {
            background: rgba(198, 40, 40, 0.1);
            color: #c62828;
        }
        
        .stat-number {
            font-size: 42px;
            font-weight: 800;
            color: var(--marron-fonce);
            margin-bottom: 10px;
            line-height: 1;
        }
        
        .stat-label {
            color: var(--texte-clair);
            font-size: 16px;
            font-weight: 500;
        }
        
        .stat-details {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--marron-clair);
            color: var(--texte-clair);
            font-size: 14px;
        }
        
        /* Table des articles */
        .products-section {
            background: linear-gradient(135deg, white 0%, var(--beige-creme) 100%);
            border-radius: var(--radius-lg);
            padding: 40px;
            box-shadow: var(--shadow-light);
            border: 2px solid var(--marron-clair);
            margin-top: 40px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--marron-clair);
        }
        
        .section-header h2 {
            color: var(--marron-fonce);
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-header h2 i {
            color: var(--or-doré);
        }
        
        .table-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-refresh {
            padding: 10px 20px;
            background: var(--beige-fonce);
            color: var(--marron-fonce);
            border: 2px solid var(--marron-clair);
            border-radius: var(--radius-sm);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-refresh:hover {
            background: var(--marron-clair);
            transform: translateY(-2px);
        }
        
        /* Table */
        .articles-table-container {
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 2px solid var(--marron-clair);
        }
        
        .articles-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
        }
        
        .articles-table thead {
            background: linear-gradient(135deg, var(--marron-fonce) 0%, var(--marron-moyen) 100%);
        }
        
        .articles-table th {
            color: var(--or-doré);
            padding: 20px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 16px;
            border-bottom: 3px solid var(--or-doré);
        }
        
        .articles-table th:first-child {
            border-radius: var(--radius-md) 0 0 0;
        }
        
        .articles-table th:last-child {
            border-radius: 0 var(--radius-md) 0 0;
        }
        
        .articles-table td {
            padding: 20px 15px;
            border-bottom: 1px solid var(--beige-fonce);
            color: var(--texte-fonce);
            vertical-align: middle;
        }
        
        .articles-table tbody tr {
            transition: var(--transition);
        }
        
        .articles-table tbody tr:hover {
            background: var(--beige-creme);
            transform: translateX(5px);
        }
        
        .article-image-cell {
            width: 80px;
        }
        
        .article-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid var(--marron-clair);
            background: var(--beige-fonce);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .article-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .article-image i {
            color: var(--marron-clair);
            font-size: 24px;
        }
        
        .article-title {
            font-weight: 600;
            color: var(--marron-fonce);
            max-width: 250px;
            line-height: 1.4;
        }
        
        .article-price {
            color: var(--or-doré);
            font-weight: 700;
            font-size: 18px;
        }
        
        .article-date {
            color: var(--texte-clair);
            font-size: 14px;
            white-space: nowrap;
        }
        
        /* Boutons d'action */
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .btn-edit {
            background: linear-gradient(135deg, var(--beige-fonce), var(--marron-clair));
            color: var(--marron-fonce);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #ffcccc, #ff9999);
            color: #c62828;
        }
        
        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn-edit:hover {
            background: linear-gradient(135deg, var(--marron-clair), var(--beige-fonce));
            border-color: var(--or-doré);
        }
        
        .btn-delete:hover {
            background: linear-gradient(135deg, #ff9999, #ffcccc);
            border-color: #c62828;
        }
        
        /* État vide */
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: var(--texte-clair);
        }
        
        .empty-state i {
            font-size: 80px;
            color: var(--marron-clair);
            margin-bottom: 25px;
            opacity: 0.7;
        }
        
        .empty-state h3 {
            font-size: 28px;
            margin-bottom: 15px;
            color: var(--marron-fonce);
        }
        
        .empty-state p {
            font-size: 16px;
            max-width: 400px;
            margin: 0 auto 30px;
            line-height: 1.6;
        }
        
        .empty-state .btn-add-large {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 15px 35px;
            background: linear-gradient(135deg, var(--or-doré), var(--or-vieux));
            color: var(--marron-fonce);
            text-decoration: none;
            border-radius: 30px;
            font-weight: 700;
            font-size: 16px;
            transition: var(--transition);
            border: 3px solid transparent;
        }
        
        .empty-state .btn-add-large:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(218, 165, 32, 0.4);
            border-color: var(--marron-clair);
        }
        
        /* Messages d'erreur */
        .error-message {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            color: #c62828;
            padding: 20px;
            border-radius: var(--radius-md);
            margin-bottom: 30px;
            border: 2px solid #ff8a80;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .error-message i {
            font-size: 24px;
        }
        
        /* Footer Dashboard */
        .dashboard-footer {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 3px solid var(--marron-clair);
            text-align: center;
            color: var(--texte-clair);
            font-size: 14px;
        }
        
        .footer-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .footer-stat {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .footer-stat i {
            color: var(--or-doré);
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 992px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .header-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .header-btn {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 0 20px;
            }
            
            .products-section {
                padding: 25px;
            }
            
            .section-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .articles-table th,
            .articles-table td {
                padding: 12px 8px;
                font-size: 14px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                padding: 6px 12px;
            }
        }
        
        @media (max-width: 576px) {
            .dashboard-title h1 {
                font-size: 28px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-number {
                font-size: 36px;
            }
            
            .articles-table {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- Header Dashboard -->
    <div class="dashboard-header">
        <div class="header-content">
            <div class="welcome-section">
                <div class="user-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="user-info">
                    <h2>Bienvenue, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                    <p>Administration EoTick - <?php echo date('d/m/Y'); ?></p>
                </div>
            </div>
            
            <div class="header-actions">
                <a href="add-article.php" class="header-btn btn-add">
                    <i class="fas fa-plus-circle"></i> Ajouter un produit
                </a>
                <a href="logout.php" class="header-btn btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </div>
    
    <!-- Contenu principal -->
    <div class="dashboard-container">
        <div class="dashboard-title">
            <i class="fas fa-tachometer-alt"></i>
            <h1>Tableau de bord Admin</h1>
        </div>
        
        <!-- Messages d'erreur -->
        <?php if (isset($db_error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <strong>Erreur base de données :</strong> <?php echo htmlspecialchars($db_error); ?>
                    <br><small>Vérifiez que la base 'eotick' existe et contient la table 'articles'</small>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Cartes de statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-gem"></i>
                    </div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        <span>+<?php echo $recent_articles; ?> récents</span>
                    </div>
                </div>
                <div class="stat-number"><?php echo $total_articles; ?></div>
                <div class="stat-label">Produits en ligne</div>
                <div class="stat-details">
                    <i class="fas fa-info-circle"></i>
                    <?php echo $recent_articles; ?> produits ajoutés cette semaine
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-chart-line"></i>
                        <span>Valeur totale</span>
                    </div>
                </div>
                <div class="stat-number"><?php echo number_format($total_value, 2, ',', ' '); ?> €</div>
                <div class="stat-label">Valeur totale du stock</div>
                <div class="stat-details">
                    <i class="fas fa-calculator"></i>
                    Moyenne : <?php echo $total_articles > 0 ? number_format($total_value / $total_articles, 2, ',', ' ') : '0'; ?> € / produit
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-eye"></i>
                        <span>Activité</span>
                    </div>
                </div>
                <div class="stat-number"><?php echo $total_articles > 0 ? 'Actif' : 'Inactif'; ?></div>
                <div class="stat-label">Statut de la boutique</div>
                <div class="stat-details">
                    <i class="fas fa-clock"></i>
                    Dernière modification : <?php echo date('H:i'); ?>
                </div>
            </div>
        </div>
        
        <!-- Section produits -->
        <div class="products-section">
            <div class="section-header">
                <h2><i class="fas fa-boxes"></i> Gestion des produits</h2>
                <div class="table-actions">
                    <a href="add-article.php" class="btn-refresh">
                        <i class="fas fa-plus"></i> Nouveau produit
                    </a>
                    <a href="admin-dashboard.php" class="btn-refresh">
                        <i class="fas fa-sync-alt"></i> Actualiser
                    </a>
                </div>
            </div>
            
            <?php if (!empty($articles)): ?>
                <div class="articles-table-container">
                    <table class="articles-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Produit</th>
                                <th>Prix</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $article): 
                                $formatted_date = date('d/m/Y', strtotime($article['created_at']));
                            ?>
                            <tr>
                                <td class="article-image-cell">
                                    <div class="article-image">
                                        <?php if (!empty($article['image_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($article['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($article['title']); ?>"
                                                 onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\"fas fa-image\"></i>';">
                                        <?php else: ?>
                                            <i class="fas fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="article-title"><?php echo htmlspecialchars($article['title']); ?></div>
                                    <small style="color: var(--texte-clair); font-size: 13px;">
                                        <?php 
                                            $desc = $article['description'] ?? '';
                                            echo strlen($desc) > 60 ? substr($desc, 0, 60) . '...' : $desc;
                                        ?>
                                    </small>
                                </td>
                                <td class="article-price"><?php echo number_format($article['price'], 2, ',', ' '); ?> €</td>
                                <td class="article-date"><?php echo $formatted_date; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-article.php?id=<?php echo $article['id']; ?>" class="btn-action btn-edit">
                                            <i class="fas fa-edit"></i> Modifier
                                        </a>
                                        <a href="delete-article.php?id=<?php echo $article['id']; ?>" 
                                           class="btn-action btn-delete"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ? Cette action est irréversible.')">
                                            <i class="fas fa-trash"></i> Supprimer
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>Aucun produit enregistré</h3>
                    <p>Commencez par ajouter votre premier produit à la boutique. Vous pourrez ensuite le modifier, le supprimer ou en ajouter d'autres.</p>
                    <a href="add-article.php" class="btn-add-large">
                        <i class="fas fa-plus-circle"></i> Ajouter mon premier produit
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer Dashboard -->
        <div class="dashboard-footer">
            <div class="footer-stats">
                <div class="footer-stat">
                    <i class="fas fa-server"></i>
                    <span>Base de données : <?php echo $total_articles; ?> enregistrements</span>
                </div>
                <div class="footer-stat">
                    <i class="fas fa-user"></i>
                    <span>Connecté en tant que : <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <div class="footer-stat">
                    <i class="fas fa-clock"></i>
                    <span>Dernière connexion : Aujourd'hui à <?php echo date('H:i'); ?></span>
                </div>
            </div>
            <p>&copy; <?php echo date('Y'); ?> EoTick - Tableau de bord d'administration</p>
            <p style="margin-top: 5px; font-size: 12px; opacity: 0.7;">
                Version 1.0 | <?php echo count($articles); ?> produits | <?php echo date('d/m/Y H:i:s'); ?>
            </p>
        </div>
    </div>
    
    <script>
        // Animation des cartes au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('animate-in');
            });
        });
        
        // Confirmation de suppression améliorée
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('⚠️ ATTENTION !\n\nÊtes-vous ABSOLUMENT sûr de vouloir supprimer ce produit ?\n\nCette action supprimera définitivement le produit de la base de données.\nCette opération est irréversible.')) {
                    e.preventDefault();
                }
            });
        });
        
        // Actualisation automatique de la page toutes les 5 minutes
        setTimeout(function() {
            window.location.reload();
        }, 5 * 60 * 1000); // 5 minutes
        
        // Animation au survol des lignes du tableau
        const tableRows = document.querySelectorAll('.articles-table tbody tr');
        tableRows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s ease';
            });
        });
    </script>
</body>
</html>