-- Création de la base de données
CREATE DATABASE IF NOT EXISTS eotick_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eotick_db;

-- Table des utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des articles
CREATE TABLE articles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255),
    price DECIMAL(10,2) DEFAULT 0.00,
    stock INT DEFAULT 0,
    category VARCHAR(50),
    published_at DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_title (title(100)),
    INDEX idx_category (category),
    INDEX idx_published_at (published_at),
    INDEX idx_created_at (created_at),
    FULLTEXT idx_search (title, content, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion de l'administrateur par défaut (mot de passe: admin123)
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@eotick.com', 'admin');

-- Insertion de quelques articles de démonstration
INSERT INTO articles (title, content, image, price, stock, category, published_at) VALUES
('Smartphone EoTick Pro', 'Un smartphone haut de gamme avec écran OLED 6.7", processeur octa-core et triple appareil photo. Batterie longue durée et charge rapide 65W.', 'smartphone_pro.jpg', 799.99, 50, 'electronics', '2023-10-15'),
('Casque Audio Bluetooth', 'Casque sans fil avec réduction de bruit active et autonomie de 30 heures. Confort optimal pour une écoute prolongée.', 'headphones_bt.jpg', 149.99, 100, 'electronics', '2023-10-10'),
('Montre Connectée Sport', 'Montre intelligente avec suivi d activité, moniteur cardiaque et notifications. Étanche jusqu à 50m.', 'smartwatch_sport.jpg', 199.99, 75, 'electronics', '2023-10-05'),
('Sac à dos Élégant', 'Sac à dos en cuir véritable avec compartiment pour ordinateur portable 15". Design moderne et fonctionnel.', 'backpack_leather.jpg', 89.99, 200, 'fashion', '2023-10-01'),
('Livre "Le Web Moderne"', 'Guide complet pour le développement web moderne avec exemples pratiques. HTML5, CSS3, JavaScript, PHP et MySQL.', 'book_web.jpg', 29.99, 150, 'books', '2023-09-28'),
('Tablette Graphique', 'Tablette graphique professionnelle pour designers et artistes. Sensibilité à la pression 8192 niveaux.', 'graphic_tablet.jpg', 299.99, 30, 'electronics', '2023-09-25'),
('Chaise de Bureau Ergonomique', 'Chaise de bureau réglable avec support lombaire. Conçue pour le confort pendant les longues heures de travail.', 'office_chair.jpg', 249.99, 80, 'home', '2023-09-20'),
('Ensemble de Casseroles', 'Ensemble de 6 casseroles en acier inoxydable avec revêtement anti-adhésif. Compatible avec tous les types de cuisinières.', 'cookware_set.jpg', 129.99, 120, 'home', '2023-09-15'),
('Vélo de Ville', 'Vélo urbain confortable avec cadre en aluminium et 7 vitesses. Idéal pour les déplacements quotidiens.', 'city_bike.jpg', 349.99, 40, 'sports', '2023-09-10'),
('Appareil Photo Reflex', 'Appareil photo reflex numérique 24MP avec objectif 18-55mm. Parfait pour les photographes débutants et confirmés.', 'dslr_camera.jpg', 599.99, 25, 'electronics', '2023-09-05');

-- Procédures stockées utiles
DELIMITER //

-- Procédure pour obtenir les statistiques
CREATE PROCEDURE GetDashboardStats()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM articles) as total_articles,
        (SELECT COUNT(*) FROM articles WHERE published_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as recent_articles,
        (SELECT SUM(stock) FROM articles) as total_stock,
        (SELECT SUM(price * stock) FROM articles) as total_value;
END //

-- Procédure pour nettoyer les anciens articles (exemple)
CREATE PROCEDURE CleanupOldArticles(IN days_old INT)
BEGIN
    DELETE FROM articles WHERE published_at < DATE_SUB(CURDATE(), INTERVAL days_old DAY);
END //

DELIMITER ;