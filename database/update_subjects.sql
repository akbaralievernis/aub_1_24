CREATE TABLE IF NOT EXISTS subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  icon VARCHAR(50) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO subjects (name, icon) VALUES 
('Разработка игр на Javascript', '🎮'),
('Правоведение, правовые основы профессиональной деятельности', '⚖️'),
('Инженерная и компьютерная графика', '📐'),
('Техническая физика', '⚛️'),
('Производственная практика', '🛠️'),
('Основы научных исследований (в соответствии с целями устойчивого развития)', '🔬'),
('Физическое воспитание', '⚽');
