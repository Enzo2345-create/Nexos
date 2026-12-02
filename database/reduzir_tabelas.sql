USE nexos;

-- ============================================================================
-- REDUZ O BANCO DE 17 PARA 13 TABELAS, SEM PERDER DADOS
--
--   Usuario        -> vira a coluna  Pessoa.foto_de_perfil
--   Administrador  -> vira a coluna  Pessoa.eh_admin   (cargo e salario eram gravados, mas nunca lidos)
--   QuizUso        -> vira a coluna  Quiz.ultimo_uso
--   QuizRotacao    -> deixa de existir (a trava do sorteio agora é GET_LOCK, feita no PHP)
--
-- Use este arquivo SÓ em um banco que já tem as tabelas antigas. FAÇA UM BACKUP ANTES.
-- Em instalação nova não precisa: os outros arquivos já criam o banco no formato novo.
-- Pode ser executado mais de uma vez: cada passo só faz algo se ainda for necessário.
-- Importe pela aba "Importar" (ou cole na aba "SQL") do phpMyAdmin.
-- ============================================================================

-- ---------------------------------------------------------------- 1) colunas novas
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pessoa' AND COLUMN_NAME = 'foto_de_perfil'),
  'DO 0', 'ALTER TABLE `pessoa` ADD COLUMN `foto_de_perfil` VARCHAR(255) NULL');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pessoa' AND COLUMN_NAME = 'eh_admin'),
  'DO 0', 'ALTER TABLE `pessoa` ADD COLUMN `eh_admin` TINYINT(1) NOT NULL DEFAULT 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quiz' AND COLUMN_NAME = 'ultimo_uso'),
  'DO 0', 'ALTER TABLE `quiz` ADD COLUMN `ultimo_uso` DATE NULL');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- ---------------------------------------------------------------- 2) copia os dados das tabelas antigas
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario'),
  'UPDATE `pessoa` p JOIN `usuario` u ON u.id_pessoa = p.id_pessoa SET p.foto_de_perfil = u.foto_de_perfil', 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'administrador'),
  'UPDATE `pessoa` p JOIN `administrador` a ON a.id_pessoa = p.id_pessoa SET p.eh_admin = 1', 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizuso'),
  'UPDATE `quiz` q JOIN `quizuso` u ON u.id_quiz = q.id_quiz SET q.ultimo_uso = u.data_uso', 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- ---------------------------------------------------------------- 3) chaves estrangeiras: de Usuario/Administrador para Pessoa
-- topico.id_usuario
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `topico` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'topico' AND COLUMN_NAME = 'id_usuario'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'topico' AND COLUMN_NAME = 'id_usuario' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `topico` ADD CONSTRAINT `fk_topico_pessoa` FOREIGN KEY (`id_usuario`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE CASCADE');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- resposta.id_usuario
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `resposta` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resposta' AND COLUMN_NAME = 'id_usuario'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resposta' AND COLUMN_NAME = 'id_usuario' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `resposta` ADD CONSTRAINT `fk_resposta_pessoa` FOREIGN KEY (`id_usuario`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE CASCADE');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- resenha.id_usuario
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `resenha` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resenha' AND COLUMN_NAME = 'id_usuario'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resenha' AND COLUMN_NAME = 'id_usuario' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `resenha` ADD CONSTRAINT `fk_resenha_pessoa` FOREIGN KEY (`id_usuario`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE CASCADE');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- avaliacaoresenha.id_usuario
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `avaliacaoresenha` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'avaliacaoresenha' AND COLUMN_NAME = 'id_usuario'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'avaliacaoresenha' AND COLUMN_NAME = 'id_usuario' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `avaliacaoresenha` ADD CONSTRAINT `fk_avaliacao_pessoa` FOREIGN KEY (`id_usuario`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE CASCADE');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- pontuacao.id_usuario
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `pontuacao` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pontuacao' AND COLUMN_NAME = 'id_usuario'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pontuacao' AND COLUMN_NAME = 'id_usuario' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `pontuacao` ADD CONSTRAINT `fk_pontuacao_pessoa` FOREIGN KEY (`id_usuario`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE CASCADE');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- quizresposta.id_usuario
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `quizresposta` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizresposta' AND COLUMN_NAME = 'id_usuario'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quizresposta' AND COLUMN_NAME = 'id_usuario' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `quizresposta` ADD CONSTRAINT `fk_quizresposta_pessoa` FOREIGN KEY (`id_usuario`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE CASCADE');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- artigo.id_admin
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `artigo` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'artigo' AND COLUMN_NAME = 'id_admin'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'artigo' AND COLUMN_NAME = 'id_admin' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `artigo` ADD CONSTRAINT `fk_artigo_pessoa` FOREIGN KEY (`id_admin`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE SET NULL');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- noticia.id_admin
SET @sql := IFNULL((SELECT CONCAT('ALTER TABLE `noticia` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'noticia' AND COLUMN_NAME = 'id_admin'
    AND REFERENCED_TABLE_NAME IN ('usuario', 'administrador') LIMIT 1), 'DO 0');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;
SET @sql := IF(EXISTS(SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'noticia' AND COLUMN_NAME = 'id_admin' AND REFERENCED_TABLE_NAME = 'pessoa'),
  'DO 0', 'ALTER TABLE `noticia` ADD CONSTRAINT `fk_noticia_pessoa` FOREIGN KEY (`id_admin`) REFERENCES `pessoa` (`id_pessoa`) ON DELETE SET NULL');
PREPARE nx FROM @sql; EXECUTE nx; DEALLOCATE PREPARE nx;

-- ---------------------------------------------------------------- 4) remove as tabelas que não são mais usadas
DROP TABLE IF EXISTS usuario, administrador, quizuso, quizrotacao;
