CREATE TABLE IF NOT EXISTS site_content (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource ENUM('banner','news','event','gallery','page','document') NOT NULL,
  title VARCHAR(180) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  excerpt TEXT NULL,
  body LONGTEXT NULL,
  image_url VARCHAR(500) NULL,
  file_url VARCHAR(500) NULL,
  event_date DATE NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_resource_slug (resource, slug),
  KEY idx_public (resource, is_published, sort_order)
);
