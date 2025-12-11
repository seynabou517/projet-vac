<?php
// controllers/ArticleController.php
require_once 'models/ArticleModel.php';

class ArticleController {
    private $articleModel;
    
    public function __construct() {
        $this->articleModel = new ArticleModel();
    }
    
    // Récupérer tous les articles
    public function getAllArticles() {
        return $this->articleModel->getAll();
    }
    
    // Récupérer les articles récents
    public function getRecentArticles($limit = 6) {
        return $this->articleModel->getRecent($limit);
    }
    
    // Récupérer un article par ID
    public function getArticle($id) {
        return $this->articleModel->getById($id);
    }
    
    // Récupérer les statistiques
    public function getStats() {
        return $this->articleModel->getStatistics();
    }
    
    // Récupérer les catégories
    public function getCategories() {
        return $this->articleModel->getCategories();
    }
    
    // Récupérer les articles par catégorie
    public function getArticlesByCategory($category) {
        return $this->articleModel->getByCategory($category);
    }
    
    // Rechercher des articles
    public function searchArticles($keyword) {
        return $this->articleModel->search($keyword);
    }
    
    // Ajouter un nouvel article
    public function addArticle($data) {
        return $this->articleModel->create($data);
    }
    
    // Mettre à jour un article
    public function updateArticle($id, $data) {
        return $this->articleModel->update($id, $data);
    }
    
    // Supprimer un article
    public function deleteArticle($id) {
        return $this->articleModel->delete($id);
    }
    
    // Mettre à jour le stock
    public function updateStock($id, $quantity) {
        return $this->articleModel->updateStock($id, $quantity);
    }
}
?>