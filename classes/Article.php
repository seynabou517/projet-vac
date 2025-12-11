<?php
class Article {
    private $db;
    private $id;
    private $title;
    private $content;
    private $image;
    private $price;
    private $stock;
    private $category;
    private $published_at;
    private $created_at;
    private $updated_at;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getTitle() { return $this->title; }
    public function getContent() { return $this->content; }
    public function getImage() { return $this->image; }
    public function getPrice() { return $this->price; }
    public function getStock() { return $this->stock; }
    public function getCategory() { return $this->category; }
    public function getPublishedAt() { return $this->published_at; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }
    
    // Setters
    public function setTitle($title) { $this->title = $title; }
    public function setContent($content) { $this->content = $content; }
    public function setImage($image) { $this->image = $image; }
    public function setPrice($price) { $this->price = $price; }
    public function setStock($stock) { $this->stock = $stock; }
    public function setCategory($category) { $this->category = $category; }
    public function setPublishedAt($published_at) { $this->published_at = $published_at; }
    
    // CRUD Methods
    
    // Créer un article
    public function create($data) {
        $sql = "INSERT INTO articles (title, content, image, price, stock, category, published_at) 
                VALUES (:title, :content, :image, :price, :stock, :category, :published_at)";
        
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([
            ':title' => $data['title'],
            ':content' => $data['content'],
            ':image' => $data['image'] ?? null,
            ':price' => $data['price'] ?? 0,
            ':stock' => $data['stock'] ?? 0,
            ':category' => $data['category'] ?? 'other',
            ':published_at' => $data['published_at']
        ]);
    }
    
    // Lire tous les articles
    public function getAll() {
        $sql = "SELECT * FROM articles ORDER BY published_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    // Lire un article par ID
    public function getById($id) {
        $sql = "SELECT * FROM articles WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    // Mettre à jour un article
    public function update($id, $data) {
        $sql = "UPDATE articles SET 
                title = :title,
                content = :content,
                image = :image,
                price = :price,
                stock = :stock,
                category = :category,
                published_at = :published_at
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([
            ':title' => $data['title'],
            ':content' => $data['content'],
            ':image' => $data['image'] ?? null,
            ':price' => $data['price'] ?? 0,
            ':stock' => $data['stock'] ?? 0,
            ':category' => $data['category'] ?? 'other',
            ':published_at' => $data['published_at'],
            ':id' => $id
        ]);
    }
    
    // Supprimer un article
    public function delete($id) {
        $sql = "DELETE FROM articles WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    // Compter le nombre d'articles
    public function count() {
        $sql = "SELECT COUNT(*) as total FROM articles";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    // Articles récents (7 derniers jours)
    public function getRecent($days = 7) {
        $sql = "SELECT COUNT(*) as recent FROM articles 
                WHERE published_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':days' => $days]);
        $result = $stmt->fetch();
        return $result['recent'];
    }
    
    // Télécharger une image
    public function uploadImage($file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        
        // Validation du type de fichier
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            return null;
        }
        
        // Validation de la taille (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            return null;
        }
        
        // Générer un nom de fichier unique
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $extension;
        $destination = UPLOAD_PATH . $filename;
        
        // Déplacer le fichier
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return $filename;
        }
        
        return null;
    }
}
?>