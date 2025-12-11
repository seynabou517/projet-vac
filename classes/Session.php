<?php
class Session {
    
    // Démarre une session si pas déjà démarrée
    public static function start() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Définit une variable de session
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    // Récupère une variable de session
    public static function get($key, $default = null) {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }
    
    // Vérifie si une variable de session existe
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    // Supprime une variable de session
    public static function remove($key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    // Détruit la session
    public static function destroy() {
        self::start();
        session_destroy();
        $_SESSION = array();
    }
    
    // Définit un message flash
    public static function setFlash($type, $message) {
        self::set('flash', ['type' => $type, 'message' => $message]);
    }
    
    // Récupère et supprime un message flash
    public static function getFlash() {
        $flash = self::get('flash');
        self::remove('flash');
        return $flash;
    }
    
    // Vérifie si l'utilisateur est connecté
    public static function isLoggedIn() {
        return self::has('user_id');
    }
    
    // Vérifie si l'utilisateur est admin
    public static function isAdmin() {
        return self::has('user_role') && self::get('user_role') === 'admin';
    }
    
    // Redirige vers une URL
    public static function redirect($url) {
        header('Location: ' . BASE_URL . $url);
        exit();
    }
    
    // Requiert une connexion
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            self::redirect('admin-login.php');
        }
    }
    
    // Requiert un rôle admin
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            self::redirect('index.php');
        }
    }
}
?>