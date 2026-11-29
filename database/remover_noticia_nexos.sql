USE nexos;

-- Remove a notícia criada sobre o próprio site (execute uma vez no phpMyAdmin, aba SQL).
DELETE FROM Noticia WHERE titulo LIKE 'Plataforma Nexos é apresentada%';
