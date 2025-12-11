<?php
// models/ArticleModel.php - VERSION CORRIGÉE
require_once __DIR__ . '/../config/config.php';

class ArticleModel {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    // CORRECTION : Enlever la condition WHERE status = 'active'
    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM articles ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // CORRECTION : Enlever la condition WHERE status = 'active'
    public function getRecent($limit = 6) {
        $stmt = $this->db->prepare("SELECT * FROM articles ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // CORRECTION : Enlever la condition WHERE status = 'active'
    public function getByCategory($category) {
        $stmt = $this->db->prepare("SELECT * FROM articles WHERE category = :category ORDER BY created_at DESC");
        $stmt->bindParam(':category', $category);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // CORRECTION : Modifier les statistiques
    public function getStatistics() {
        $stats = [
            'total' => 0,
            'in_stock' => 0,
            'out_of_stock' => 0
        ];
        
        try {
            // Total articles
            $stmt = $this->db->query("SELECT COUNT(*) FROM articles");
            $stats['total'] = $stmt->fetchColumn();
            
            // Articles en stock (stock > 0)
            $stmt = $this->db->query("SELECT COUNT(*) FROM articles WHERE stock > 0");
            $stats['in_stock'] = $stmt->fetchColumn();
            
            // Articles en rupture (stock = 0)
            $stmt = $this->db->query("SELECT COUNT(*) FROM articles WHERE stock = 0 OR stock IS NULL");
            $stats['out_of_stock'] = $stmt->fetchColumn();
            
            // Pour compatibilité avec admin-dashboard.php
            $stats['active'] = $stats['total']; // Tous les articles sont actifs
            
        } catch(Exception $e) {
            error_log("Erreur stats: " . $e->getMessage());
        }
        
        return $stats;
    }
    
    // CORRECTION : Enlever 'status' de l'INSERT
    public function create($data) {
        $sql = "INSERT INTO articles (title, description, price, stock, category, image_url, created_at) 
                VALUES (:title, :description, :price, :stock, :category, :image_url, NOW())";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    // CORRECTION : Enlever la condition WHERE status = 'active'
    public function search($keyword) {
        $stmt = $this->db->prepare("
            SELECT * FROM articles 
            WHERE (title LIKE :keyword OR description LIKE :keyword) 
            ORDER BY created_at DESC
        ");
        
        $searchTerm = "%" . $keyword . "%";
        $stmt->bindParam(':keyword', $searchTerm);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // CORRECTION : Enlever la condition WHERE status = 'active'
    public function getCategories() {
        $stmt = $this->db->query("
            SELECT DISTINCT category 
            FROM articles 
            WHERE category IS NOT NULL AND category != '' 
            ORDER BY category
        ");
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    // Les autres méthodes restent inchangées
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function update($id, $data) {
        $data['id'] = $id;
        
        $sql = "UPDATE articles SET 
                title = :title,
                description = :description,
                price = :price,
                stock = :stock,
                category = :category,
                image_url = :image_url,
                updated_at = NOW()
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    public function delete($id) {
        // Suppression directe ou soft delete selon votre préférence
        $stmt = $this->db->prepare("DELETE FROM articles WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function updateStock($id, $quantity) {
        $stmt = $this->db->prepare("UPDATE articles SET stock = :stock WHERE id = :id");
        $stmt->bindParam(':stock', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>