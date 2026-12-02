CREATE DATABASE IF NOT EXISTS nexos;
USE nexos;

CREATE TABLE Pessoa (
    id_pessoa INT PRIMARY KEY AUTO_INCREMENT,
    nome_pessoa VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    cpf VARCHAR(14) NOT NULL UNIQUE,
    dt_nasc DATE NOT NULL,
    foto_de_perfil VARCHAR(255) NULL,
    eh_admin TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE Resenha (
    id_resenha INT PRIMARY KEY AUTO_INCREMENT,
    autor VARCHAR(150) NOT NULL,
    data_post DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    avaliacao INT NOT NULL,
    id_usuario INT NOT NULL,
    CONSTRAINT fk_resenha_pessoa 
        FOREIGN KEY (id_usuario) REFERENCES Pessoa(id_pessoa)
        ON DELETE CASCADE
);

