<?php
// controllers/AuthController.php
require_once 'models/UserModel.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new UserModel();
    }
    
    // Méthode de connexion
    public function login($username, $password) {
        $user = $this->userModel->authenticate($username, $password);
        
        if ($user) {
            // Créer la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['login_time'] = time();
            
            // Regénérer l'ID de session pour la sécurité
            session_regenerate_id(true);
            
            return true;
        }
        
        return false;
    }
    
    // Méthode de déconnexion
    public function logout() {
        // Vider la session
        $_SESSION = [];
        
        // Supprimer le cookie de session
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Détruire la session
        session_destroy();
        
        return true;
    }
    
    // Vérifier si l'utilisateur est connecté
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
    }
    
    // Vérifier si l'utilisateur est admin
    public static function isAdmin() {
        return self::isLoggedIn() && $_SESSION['user_role'] === 'admin';
    }
    
    // Rediriger si non connecté
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: admin-login.php');
            exit();
        }
    }
    
    // Rediriger si non admin
    public static function requireAdmin() {
        if (!self::isAdmin()) {
            header('Location: admin-login.php');
            exit();
        }
    }
    
    // Créer un compte admin (pour l'installation)
    public function createAdmin($username, $password, $email = '') {
        return $this->userModel->createAdmin($username, $password, $email);
    }
}
?>