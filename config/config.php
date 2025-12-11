<?php
// config/config.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'eotick_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration de l'application
define('APP_NAME', 'EoTick - Artisanat d\'Exception');
define('APP_VERSION', '1.0.0');
define('SITE_URL', 'http://localhost/Boutique/');

// Palette de couleurs
define('COLOR_MARRON_FONCE', '#8B4513');
define('COLOR_MARRON_MOYEN', '#A0522D');
define('COLOR_MARRON_CLAIR', '#D2B48C');
define('COLOR_BEIGE_FONCE', '#F5DEB3');
define('COLOR_BEIGE_CLAIR', '#FAF0E6');
define('COLOR_BEIGE_CREME', '#FFF8DC');
define('COLOR_OR_VIEUX', '#DAA520');
define('COLOR_BLANC_CASSE', '#F5F5DC');

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Europe/Paris');

// Fonction de connexion à la base de données
function getDB() {
    static $db = null;
    
    if ($db === null) {
        try {
            $db = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }
    
    return $db;
}

// Fonction pour vérifier si admin est connecté
function isAdminLoggedIn() {
    return isset($_SESSION['user_id']) && 
           isset($_SESSION['user_role']) && 
           $_SESSION['user_role'] === 'admin';
}

// Fonction pour rediriger si non connecté
function requireAdminAuth() {
    if (!isAdminLoggedIn()) {
        header('Location: admin-login.php');
        exit();
    }
}

// Fonction pour formater les prix
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' €';
}

// Auto-loader pour les classes
spl_autoload_register(function ($className) {
    $paths = [
        __DIR__ . '/../controllers/' . $className . '.php',
        __DIR__ . '/../models/' . $className . '.php'
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});
?>