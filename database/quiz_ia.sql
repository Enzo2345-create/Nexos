USE nexos;

-- Execute uma única vez, depois de quiz_diario.sql e quiz_banco_avancado.sql.
ALTER TABLE Quiz ADD COLUMN data_geracao DATE NULL AFTER fonte;
CREATE INDEX idx_quiz_data_geracao_publicado ON Quiz(data_geracao, publicado);
