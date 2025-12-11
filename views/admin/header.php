<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>EoTick Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/styles.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-page">
    <!-- Sidebar Admin -->
    <div class="admin-sidebar">
        <div class="admin-logo">
            <h2><i class="fas fa-lock"></i> EoTick Admin</h2>
        </div>
        
        <nav class="admin-nav">
            <ul>
                <li><a href="<?php echo BASE_URL; ?>admin-dashboard.php" 
                       class="<?php echo basename($_SERVER['PHP_SELF']) == 'admin-dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Tableau de bord
                </a></li>
                <li><a href="<?php echo BASE_URL; ?>add-article.php" 
                       class="<?php echo basename($_SERVER['PHP_SELF']) == 'add-article.php' ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i> Ajouter un article
                </a></li>
                <li><a href="<?php echo BASE_URL; ?>logout.php" id="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a></li>
            </ul>
        </nav>
        
        <div class="admin-info">
            <p><i class="fas fa-user-circle"></i> Connecté en tant qu'<strong><?php echo Session::get('username', 'Admin'); ?></strong></p>
            <p><i class="fas fa-calendar"></i> <?php echo date('d/m/Y'); ?></p>
        </div>
    </div>
    
    <!-- Messages flash -->
    <?php $flash = Session::getFlash(); ?>
    <?php if ($flash): ?>
        <div class="flash-message-admin <?php echo $flash['type']; ?>">
            <?php echo htmlspecialchars($flash['message']); ?>
            <span class="close-flash">&times;</span>
        </div>
    <?php endif; ?>