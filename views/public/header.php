<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>EoTick - Boutique en ligne</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- En-tête avec navigation -->
    <header>
        <div class="container">
            <div class="logo">
                <h1>EoTick</h1>
                <span>Boutique en ligne</span>
            </div>
            <nav>
                <ul>
                    <li><a href="<?php echo BASE_URL; ?>index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Accueil</a></li>
                    <li><a href="#products">Produits</a></li>
                    <li><a href="#about">À propos</a></li>
                    <li><a href="#contact">Contact</a></li>
                    <?php if (Session::isLoggedIn() && Session::isAdmin()): ?>
                        <li><a href="<?php echo BASE_URL; ?>admin-dashboard.php" class="admin-btn"><i class="fas fa-lock"></i> Admin</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo BASE_URL; ?>admin-login.php" class="admin-btn"><i class="fas fa-lock"></i> Admin</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="mobile-menu">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <!-- Messages flash -->
    <?php $flash = Session::getFlash(); ?>
    <?php if ($flash): ?>
        <div class="flash-message <?php echo $flash['type']; ?>">
            <div class="container">
                <?php echo htmlspecialchars($flash['message']); ?>
                <span class="close-flash">&times;</span>
            </div>
        </div>
    <?php endif; ?>