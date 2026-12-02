<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Nexos: fórum educativo sobre diversidade étnico-racial.">
    <title><?= e($title ?? 'Nexos') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('assets/favicon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Hind:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/estilo.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/acessibilidade.css') ?>">
    <script>
    // Aplica tamanho da letra e alto contraste antes de desenhar a página
    (function () {
        try {
            var v = JSON.parse(localStorage.getItem('nexos_acessibilidade'));
            var n = [85, 100, 115, 130, 150];
            if (v && typeof v === 'object') {
                var i = parseInt(v.nivel, 10);
                if (!isNaN(i) && i >= 0 && i < n.length) document.documentElement.style.fontSize = n[i] + '%';
                if (v.contraste === true) document.documentElement.classList.add('alto-contraste');
            }
        } catch (e) {}
    })();
    </script>
</head>
<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<body data-role="<?= e($_SESSION['user']['role'] ?? '') ?>"<?= !empty($homePage) ? ' data-bs-spy="scroll" data-bs-target="#menuPrincipal" data-bs-offset="100" tabindex="0"' : '' ?>>
<?= $content ?>

<!-- ===================== ACESSIBILIDADE ===================== -->
<div class="a11y" id="barraAcessibilidade">
    <button type="button" class="a11y-toggle" id="btnAcessibilidade" aria-expanded="false" aria-controls="painelAcessibilidade" aria-label="Abrir opções de acessibilidade" title="Acessibilidade">
        <i class="bi bi-universal-access" aria-hidden="true"></i>
    </button>
    <div class="a11y-panel" id="painelAcessibilidade" role="region" aria-label="Opções de acessibilidade" hidden>
        <p class="a11y-title">Acessibilidade</p>

        <div class="a11y-group">
            <span class="a11y-label" id="a11yRotuloFonte">Tamanho da letra</span>
            <div class="a11y-row" role="group" aria-labelledby="a11yRotuloFonte">
                <button type="button" class="a11y-btn" id="a11yMenos" aria-label="Diminuir o tamanho da letra">A&minus;</button>
                <span class="a11y-valor" id="a11yValor" aria-hidden="true">100%</span>
                <button type="button" class="a11y-btn" id="a11yMais" aria-label="Aumentar o tamanho da letra">A+</button>
            </div>
        </div>

        <div class="a11y-group">
            <span class="a11y-label" id="a11yRotuloContraste">Contraste</span>
            <button type="button" class="a11y-btn w-100" id="a11yContraste" aria-pressed="false" aria-labelledby="a11yRotuloContraste a11yEstado">
                <i class="bi bi-circle-half" aria-hidden="true"></i> Alto contraste: <span class="a11y-estado" id="a11yEstado">Desligado</span>
            </button>
        </div>

        <button type="button" class="a11y-btn a11y-reset" id="a11yReset">
            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Restaurar padrão
        </button>
        <p class="visually-hidden" id="a11yAviso" role="status" aria-live="polite"></p>
    </div>
</div>

<!-- ===================== VLIBRAS (tradução para Libras) ===================== -->
<div vw class="enabled">
    <div vw-access-button class="active"></div>
    <div vw-plugin-wrapper>
        <div class="vw-plugin-top-wrapper"></div>
    </div>
</div>
<script src="https://vlibras.gov.br/app/vlibras-plugin.js"></script>
<script>
    // O VLibras precisa de internet. Se o script não carregar, o resto do site continua funcionando.
    if (window.VLibras) { new window.VLibras.Widget('https://vlibras.gov.br/app'); }
</script>

<script src="<?= asset('js/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= asset('js/acessibilidade.js') ?>" defer></script>
<script src="<?= asset('js/app.js') ?>" defer></script>
<?php if (!empty($pageScript)): ?>
<script src="<?= asset($pageScript) ?>" defer></script>
<?php endif; ?>
</body>
</html>
