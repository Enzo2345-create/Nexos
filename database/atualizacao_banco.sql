USE nexos;

-- Rode UMA vez, com um usuário que tenha permissão de alterar tabelas (por exemplo o root do MySQL que hospeda
-- o banco compartilhado). NÃO cria nenhuma tabela nova: só acrescenta colunas em tabelas que já existem.
-- (Se não rodar, o site tenta criar estas colunas sozinho quando o usuário do banco tiver permissão.)

-- Cópia da foto de perfil, para ela aparecer em todos os computadores que usam o mesmo banco
ALTER TABLE Pessoa
    ADD COLUMN IF NOT EXISTS foto_dados MEDIUMBLOB NULL;

-- Imagem, legenda e cópia da imagem nas respostas das discussões (MariaDB/XAMPP: pode rodar de novo sem erro)
ALTER TABLE Resposta
    ADD COLUMN IF NOT EXISTS imagem VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS legenda VARCHAR(200) NULL,
    ADD COLUMN IF NOT EXISTS imagem_dados MEDIUMBLOB NULL;
