CREATE DATABASE IF NOT EXISTS shopping_brincadeira
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE shopping_brincadeira;

CREATE TABLE IF NOT EXISTS sessoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  atracao VARCHAR(80) NOT NULL,
  duracao_min INT NOT NULL,
  entrada_em DATETIME NOT NULL,
  saida_em DATETIME NULL,
  encerrado TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_encerrado_entrada (encerrado, entrada_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
