USE nexos;

-- Cadastra os 4 códigos de administrador iniciais (só os hashes ficam no banco).
-- Execute UMA vez no phpMyAdmin (banco nexos > aba SQL). Pode rodar de novo sem duplicar.
CREATE TABLE IF NOT EXISTS CodigoAdministrador (
    id_codigo INT AUTO_INCREMENT PRIMARY KEY,
    codigo_hash CHAR(64) NOT NULL UNIQUE,
    usado_por INT NULL,
    usado_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_codigo_admin_pessoa FOREIGN KEY (usado_por) REFERENCES pessoa(id_pessoa) ON DELETE SET NULL
) CHARACTER SET utf8mb4;

INSERT IGNORE INTO CodigoAdministrador (codigo_hash) VALUES
    ('eb8c9ad0a02cae7619b7672134ff11e5051b1414aec4ce89c6402040dec25092'),
    ('cbb8ace0002e718f8201c06bcef9afd46b0ea027fde504b449ff7a2a770b61e6'),
    ('7b889375b130428d22112e43a814f8a3bcfdc7485c1ca6179ebd0dca6a025ca8'),
    ('7224a71293ac5eb7ab277197d095bb995d0ef8f32c2f10deac8b5e14ee124210');
