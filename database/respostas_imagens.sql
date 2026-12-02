USE nexos;

-- Imagem e legenda nas respostas das discussões.
-- (O site também cria estas colunas sozinho na primeira resposta com imagem; use este arquivo se preferir aplicar à mão.)
ALTER TABLE Resposta
    ADD COLUMN imagem VARCHAR(255) NULL,
    ADD COLUMN legenda VARCHAR(200) NULL;
