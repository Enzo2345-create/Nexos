USE nexos;

-- Remove as notícias de exemplo (sem link para uma matéria real). Execute uma vez no phpMyAdmin, aba SQL.
DELETE FROM Noticia WHERE link IS NULL OR link = '';
