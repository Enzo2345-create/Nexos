USE nexos;

CREATE TABLE IF NOT EXISTS CodigoAdministrador (
    id_codigo INT AUTO_INCREMENT PRIMARY KEY,
    codigo_hash CHAR(64) NOT NULL UNIQUE,
    usado_por INT NULL,
    usado_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_codigo_admin_pessoa FOREIGN KEY (usado_por) REFERENCES pessoa(id_pessoa) ON DELETE SET NULL
) CHARACTER SET utf8mb4;
