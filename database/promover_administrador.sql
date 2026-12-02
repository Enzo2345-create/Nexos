USE nexos;

-- Crie primeiro uma conta normalmente e substitua pelo e-mail dessa conta.
-- Administrador é a pessoa com eh_admin = 1 (a conta continua sendo uma conta comum, com perfil e foto).
UPDATE Pessoa SET eh_admin = 1
WHERE email = 'troque-pelo-email-do-professor@escola.edu.br';
