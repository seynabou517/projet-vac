<?php
// models/UserModel.php
class UserModel {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    // Vérifier les identifiants de connexion
    public function authenticate($username, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, username, password, role, email, created_at 
                FROM users 
                WHERE username = :username AND role = 'admin'
            ");
            
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                return $user;
            }
            
            return false;
            
        } catch(PDOException $e) {
            error_log("Erreur d'authentification : " . $e->getMessage());
            return false;
        }
    }
    
    // Récupérer un utilisateur par ID
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }
    
    // Créer un nouvel utilisateur admin
    public function createAdmin($username, $password, $email = '') {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $this->db->prepare("
                INSERT INTO users (username, password, email, role, created_at) 
                VALUES (:username, :password, :email, 'admin', NOW())
            ");
            
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hash);
            $stmt->bindParam(':email', $email);
            
            return $stmt->execute();
            
        } catch(PDOException $e) {
            error_log("Erreur création admin : " . $e->getMessage());
            return false;
        }
    }
    
    // Vérifier si l'admin existe
    public function adminExists() {
        $stmt = $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        return $stmt->fetchColumn() > 0;
    }
    
    // Récupérer tous les admins
    public function getAllAdmins() {
        $stmt = $this->db->query("SELECT * FROM users WHERE role = 'admin' ORDER BY username");
        return $stmt->fetchAll();
    }
    
    // Mettre à jour le mot de passe
    public function updatePassword($userId, $newPassword) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("
            UPDATE users SET password = :password WHERE id = :id
        ");
        
        $stmt->bindParam(':password', $hash);
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
}
?>