-- MySQL 8.0.16+ ou MariaDB 10.4+. Importar em banco novo.
-- Todos os dados de pessoas abaixo são fictícios.
CREATE DATABASE IF NOT EXISTS petmatch CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE petmatch;
SET NAMES utf8mb4;

CREATE TABLE especies (
    id VARCHAR(4) PRIMARY KEY,
    nome VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE pets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(20) NOT NULL UNIQUE,
    nome VARCHAR(60) NOT NULL,
    especie_id VARCHAR(4) NOT NULL,
    porte ENUM('pequeno', 'medio', 'grande') NOT NULL,
    CONSTRAINT fk_pets_especie FOREIGN KEY (especie_id) REFERENCES especies(id)
) ENGINE=InnoDB;

CREATE TABLE pre_cadastros (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    requisicao CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    telefone VARCHAR(11) NOT NULL,
    nascimento DATE NOT NULL,
    cpf CHAR(11) NULL,
    cidade VARCHAR(120) NOT NULL,
    cep CHAR(8) NULL,
    moradia ENUM('casa-quintal', 'casa', 'apartamento', 'sitio') NOT NULL,
    pessoas TINYINT UNSIGNED NULL,
    outros_animais ENUM('nao', 'caes', 'gatos', 'ambos') NOT NULL,
    pet_id INT UNSIGNED NULL,
    porte ENUM('indiferente', 'pequeno', 'medio', 'grande') NOT NULL,
    motivo VARCHAR(2000) NOT NULL,
    status ENUM('pendente', 'em_analise', 'concluido') NOT NULL DEFAULT 'pendente',
    termos_aceitos_em TIMESTAMP NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_pessoas CHECK (pessoas BETWEEN 1 AND 20),
    CONSTRAINT fk_cadastro_pet FOREIGN KEY (pet_id) REFERENCES pets(id),
    INDEX idx_status_criado (status, criado_em)
) ENGINE=InnoDB;

CREATE TABLE preferencias_especies (
    pre_cadastro_id INT UNSIGNED NOT NULL,
    especie_id VARCHAR(4) NOT NULL,
    PRIMARY KEY (pre_cadastro_id, especie_id),
    CONSTRAINT fk_preferencia_cadastro FOREIGN KEY (pre_cadastro_id)
        REFERENCES pre_cadastros(id) ON DELETE CASCADE,
    CONSTRAINT fk_preferencia_especie FOREIGN KEY (especie_id) REFERENCES especies(id)
) ENGINE=InnoDB;

START TRANSACTION;
INSERT INTO especies (id, nome) VALUES ('cao', 'Cão'), ('gato', 'Gato');
INSERT INTO pets (id, slug, nome, especie_id, porte) VALUES
    (1, 'rex', 'Rex', 'cao', 'medio'),
    (2, 'thor', 'Thor', 'cao', 'medio'),
    (3, 'bob', 'Bob', 'cao', 'pequeno'),
    (4, 'luna', 'Luna', 'gato', 'pequeno'),
    (5, 'mia', 'Mia', 'gato', 'pequeno'),
    (6, 'nina', 'Nina', 'gato', 'pequeno');

INSERT INTO pre_cadastros
    (id, requisicao, nome, email, telefone, nascimento, cpf, cidade, cep,
     moradia, pessoas, outros_animais, pet_id, porte, motivo, termos_aceitos_em)
VALUES
    (1, '00000000000000000000000000000001', 'Pessoa Teste A', 'teste.a@example.com',
     '31000000000', '1995-05-20', NULL, 'Belo Horizonte', '30000000',
     'casa-quintal', 3, 'nao', 1, 'medio', 'Tenho espaço e tempo para passear com o Rex.', CURRENT_TIMESTAMP),
    (2, '00000000000000000000000000000002', 'Pessoa Teste B', 'teste.b@example.com',
     '31000000001', '1990-08-10', NULL, 'Contagem', NULL,
     'apartamento', NULL, 'gatos', NULL, 'indiferente', 'Quero ajuda para escolher um pet.', CURRENT_TIMESTAMP);
INSERT INTO preferencias_especies VALUES (1, 'cao'), (2, 'cao'), (2, 'gato');
COMMIT;
