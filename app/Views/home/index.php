<!-- ===================== BARRA SUPERIOR ===================== -->
  <div class="topbar">
    <div class="container d-flex justify-content-between gap-3">
      <span>Diversidade étnico-racial em debate</span>
      <span class="d-none d-md-inline"><a href="#artigos">Artigos</a> · <a href="#noticias">Notícias</a> · <a href="#comunidade">Comunidade</a> · <a href="#desafio">Quizes</a></span>
    </div>
  </div>

  <!-- ===================== MENU ===================== -->
  <nav class="navbar navbar-expand-lg navbar-raizes sticky-top py-3" id="navbar">
    <div class="container">
      <a class="brand-raizes" href="#inicio" aria-label="Nexos, voltar ao início">NEXOS<span class="dot" aria-hidden="true"></span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="menuPrincipal">
        <ul class="navbar-nav mx-auto">
          <li class="nav-item"><a class="nav-link" href="#inicio">Início</a></li>
          <li class="nav-item"><a class="nav-link" href="#artigos">Artigos</a></li>
          <li class="nav-item"><a class="nav-link" href="#noticias">Notícias</a></li>
          <li class="nav-item"><a class="nav-link" href="#comunidade">Comunidade</a></li>
          <li class="nav-item"><a class="nav-link" href="#glossario">Glossário</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('sobre') ?>">Sobre nós</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
          <span class="points-pill" title="Seus pontos"><i class="bi bi-star-fill"></i> <span class="js-meus-pontos"><?= (int)($userPoints ?? 0) ?></span> pts</span>
          <?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
          <?php $csrfToken = $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); ?>
          <?php if (!empty($_SESSION['user'])): ?>
            <?php $firstName = preg_split('/\s+/', trim($_SESSION['user']['name']))[0] ?? ''; ?>
            <div class="dropdown">
              <button class="btn account-menu dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                <?php if (!empty($_SESSION['user']['photo'])): ?>
                  <img class="account-avatar" src="<?= asset($_SESSION['user']['photo']) ?>" alt="Foto de <?= e($firstName) ?>">
                <?php else: ?>
                  <span class="account-avatar account-avatar-placeholder" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                <?php endif; ?>
                <span><?= e($firstName) ?></span>
              </button>
              <div class="dropdown-menu dropdown-menu-end account-dropdown p-3">
                <div class="fw-semibold mb-2">Sua conta</div>
                <div class="small text-soft mb-2">@<?= e($_SESSION['user']['username'] ?? '') ?></div>
                <a class="btn btn-raizes-outline btn-sm w-100 mb-2" href="<?= url('auth/profile') ?>"><i class="bi bi-person me-1"></i>Ver e editar perfil</a>
                <?php if (($_SESSION['user']['role'] ?? '') === 'administrador'): ?><a class="btn btn-raizes btn-sm w-100 mb-2" href="<?= url('admin/index') ?>"><i class="bi bi-gear me-1"></i>Gestão de conteúdo</a><a class="btn btn-raizes-outline btn-sm w-100 mb-2" href="<?= url('user/index') ?>"><i class="bi bi-people me-1"></i>Gerenciar usuários</a><?php endif; ?>
                <?php if (!empty($_SESSION['photo_error'])): ?>
                  <div class="alert alert-danger py-2 small" role="alert"><?= e($_SESSION['photo_error']) ?></div>
                  <?php unset($_SESSION['photo_error']); ?>
                <?php endif; ?>
                <form method="post" action="<?= url('auth/photo') ?>" enctype="multipart/form-data">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <label class="form-label small mb-1" for="profilePhoto">Foto de perfil</label>
                  <input class="form-control form-control-sm mb-2" type="file" id="profilePhoto" name="photo" accept="image/jpeg,image/png,image/webp" required>
                  <div class="form-text mb-2">JPG, PNG ou WEBP · até 3 MB</div>
                  <button class="btn btn-raizes btn-sm w-100" type="submit">Salvar foto</button>
                </form>
                <hr>
                <form method="post" action="<?= url('auth/logout') ?>">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <button class="btn btn-raizes-outline btn-sm w-100" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Deslogar</button>
                </form>
              </div>
            </div>
          <?php else: ?>
            <button class="btn btn-raizes-outline btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#modalEntrar"><i class="bi bi-box-arrow-in-right me-1"></i>Entrar / Login</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <main>
    <!-- ===================== INÍCIO (CAPA) ===================== -->
    <section class="hero" id="inicio">
      <div class="container">
        <div class="edition-line">
          <span class="kicker">Edição comunitária</span>
          <span class="kicker text-maroon">Nº 01 · 2026</span>
        </div>

        <div class="reveal hero-intro">
          <h1>Diversidade não é tema de um dia. <em>É conversa de todo dia.</em></h1>
          <p class="lead mb-4">
            Um espaço seguro para estudantes e professores debaterem, lerem e aprenderem sobre as muitas
            raízes que formam o Brasil — negras, indígenas, asiáticas, ciganas, imigrantes.
          </p>
          <div class="d-flex flex-wrap gap-3 mb-5">
            <a href="#comunidade" class="btn btn-raizes">Entrar na conversa <i class="bi bi-arrow-right ms-2"></i></a>
            <a href="#desafio" class="btn btn-raizes-outline">Fazer o desafio</a>
          </div>
        </div>

        <?php
        $logado = !empty($_SESSION['user']['id']);
        $imgUrl = static fn (string $img): string => preg_match('#^https?://#i', $img) ? e($img) : asset($img);
        $carrossel = static function (array $itens, string $id) use ($imgUrl): void { ?>
          <div id="<?= e($id) ?>" class="carousel slide destaque-carousel" data-bs-ride="carousel" data-bs-interval="7000" aria-roledescription="carrossel">
            <div class="carousel-inner">
              <?php foreach ($itens as $i => $it): ?>
                <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
                  <article class="destaque-slide">
                    <div class="destaque-media">
                      <?php if (!empty($it['imagem'])): ?>
                        <img src="<?= $imgUrl($it['imagem']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                      <?php endif; ?>
                      <div class="destaque-padrao" aria-hidden="true"><i class="bi <?= e($it['icone']) ?>"></i></div>
                    </div>
                    <div class="destaque-body">
                      <div class="destaque-meta">
                        <span class="badge-cat badge-<?= e($it['slug']) ?>"><?= e($it['rotulo']) ?></span>
                        <?php if (!empty($it['selo'])): ?><span class="destaque-selo"><?= e($it['selo']) ?></span><?php endif; ?>
                      </div>
                      <h3><?= e($it['titulo']) ?></h3>
                      <p><?= e($it['resumo']) ?></p>
                      <div class="d-flex flex-wrap gap-2 mt-auto">
                        <?php if ($it['tipo'] === 'artigo'): ?>
                          <button type="button" class="btn btn-raizes btn-sm" data-artigo="artigo-<?= (int) $it['id'] ?>" data-artigo-id="<?= (int) $it['id'] ?>"><?= $it['externo'] ? 'Ver resenhas' : 'Ler artigo' ?> <i class="bi bi-arrow-right"></i></button>
                          <?php if ($it['externo']): ?>
                            <a class="btn btn-raizes-outline btn-sm" href="<?= e($it['link']) ?>" target="_blank" rel="noopener noreferrer">Ler em <?= e($it['fonte']) ?> <i class="bi bi-box-arrow-up-right"></i></a>
                          <?php endif; ?>
                        <?php elseif ($it['tipo'] === 'forum'): ?>
                          <a class="btn btn-raizes btn-sm" href="#comunidade">Entrar na discussão <i class="bi bi-arrow-right"></i></a>
                        <?php else: ?>
                          <a class="btn btn-raizes btn-sm" href="<?= e($it['link']) ?>"<?= $it['externo'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>Ler notícia <i class="bi bi-arrow-right"></i></a>
                        <?php endif; ?>
                      </div>
                    </div>
                  </article>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="destaque-controles">
              <div class="carousel-indicators">
                <?php foreach ($itens as $i => $it): ?>
                  <button type="button" data-bs-target="#<?= e($id) ?>" data-bs-slide-to="<?= (int) $i ?>"<?= $i === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Slide <?= (int) $i + 1 ?>"></button>
                <?php endforeach; ?>
              </div>
              <div class="d-flex gap-2">
                <button type="button" class="destaque-seta" data-bs-target="#<?= e($id) ?>" data-bs-slide="prev" aria-label="Anterior"><i class="bi bi-arrow-left"></i></button>
                <button type="button" class="destaque-seta" data-bs-target="#<?= e($id) ?>" data-bs-slide="next" aria-label="Próximo"><i class="bi bi-arrow-right"></i></button>
              </div>
            </div>
          </div>
        <?php }; ?>

        <?php if (!empty($destaquesAlta) || $logado): ?>
          <div class="destaques reveal" id="destaques">
            <div class="destaques-head">
              <h2 class="destaques-titulo">Em destaque</h2>
              <div class="d-flex flex-wrap gap-2" id="abasDestaques">
                <button type="button" class="btn-chip active" data-painel="alta"><i class="bi bi-fire" aria-hidden="true"></i> Em alta</button>
                <?php if ($logado): ?>
                  <button type="button" class="btn-chip" data-painel="voce"><i class="bi bi-heart" aria-hidden="true"></i> Para você</button>
                <?php endif; ?>
              </div>
            </div>

            <div data-painel-destaque="alta">
              <?php if (!empty($destaquesAlta)): $carrossel($destaquesAlta, 'carrosselAlta'); else: ?>
                <p class="text-soft mb-0">Ainda não há movimento suficiente para montar o que está em alta.</p>
              <?php endif; ?>
            </div>

            <?php if ($logado): ?>
              <div data-painel-destaque="voce" class="d-none">
                <?php if (!empty($destaquesVoce)): $carrossel($destaquesVoce, 'carrosselVoce'); else: ?>
                  <div class="destaque-vazio">
                    <h3>Seus assuntos favoritos aparecem aqui</h3>
                    <p>Leia artigos, escreva resenhas ou participe do fórum. Com o tempo, esta aba mostra os temas que você mais acompanha.</p>
                    <div class="d-flex flex-wrap gap-2">
                      <a href="#artigos" class="btn btn-raizes btn-sm">Ver artigos</a>
                      <a href="#comunidade" class="btn btn-raizes-outline btn-sm">Ir ao fórum</a>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      </div>
    </section>

    <!-- Faixa com os povos -->
    <div class="marquee" aria-label="Povos que formam o Brasil">
      <div class="marquee-track">
        <span>Povos indígenas</span><span class="star">✷</span><span>Afro-brasileiros</span><span class="star">✷</span><span>Quilombolas</span><span class="star">✷</span><span>Asiático-brasileiros</span><span class="star">✷</span><span>Povos ciganos</span><span class="star">✷</span><span>Ribeirinhos</span><span class="star">✷</span><span>Imigrantes e refugiados</span><span class="star">✷</span><span>Povos de terreiro</span><span class="star">✷</span>
        <span aria-hidden="true">Povos indígenas</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Afro-brasileiros</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Quilombolas</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Asiático-brasileiros</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Povos ciganos</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Ribeirinhos</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Imigrantes e refugiados</span><span class="star" aria-hidden="true">✷</span><span aria-hidden="true">Povos de terreiro</span><span class="star" aria-hidden="true">✷</span>
      </div>
    </div>

    <!-- Como funciona -->
    <section class="section" id="sobre">
      <div class="container">
        <div class="section-head reveal">
          <h2 class="section-title">Como funciona</h2>
          <p class="text-soft mb-0" style="max-width: 32rem">Fórum, artigos, notícias e desafios num só lugar, para apoiar a aplicação da Lei 10.639/2003 na escola.</p>
        </div>
        <div class="row g-0 pillars reveal">
          <div class="col-md-6 col-lg-3"><div class="pillar">
            <span class="pillar-num">01</span><span class="kicker">Comunidade</span>
            <h3>Fórum de discussão</h3>
            <p>Publique opiniões, tire dúvidas e participe de debates mediados entre estudantes e professores.</p>
          </div></div>
          <div class="col-md-6 col-lg-3"><div class="pillar">
            <span class="pillar-num">02</span><span class="kicker">Leitura</span>
            <h3>Artigos educativos</h3>
            <p>Textos sobre história, cultura afro-brasileira e indígena e educação antirracista.</p>
          </div></div>
          <div class="col-md-6 col-lg-3"><div class="pillar">
            <span class="pillar-num">03</span><span class="kicker">Atualidade</span>
            <h3>Notícias</h3>
            <p>Acontecimentos, dados e iniciativas sobre diversidade no Brasil e no mundo.</p>
          </div></div>
          <div class="col-md-6 col-lg-3"><div class="pillar">
            <span class="pillar-num">04</span><span class="kicker">Gamificação</span>
            <h3>Pontos e desafios</h3>
            <p>Ganhe pontos ao participar, ler artigos e responder ao desafio do dia.</p>
          </div></div>
        </div>
      </div>
    </section>

    <!-- Citação -->
    <section class="section quote-section">
      <div class="container">
        <div class="row justify-content-center text-center">
          <div class="col-lg-10 reveal">
            <p class="quote-block mb-4">A escola não é um espaço neutro: ela reproduz ou combate os preconceitos presentes na sociedade.</p>
            <p class="kicker text-maroon mb-0">— Inspirado em Nilma Lino Gomes (2017)</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== ARTIGOS ===================== -->
    <section class="section" id="artigos">
      <div class="container">
        <div class="section-head reveal">
          <h2 class="section-title">Artigos</h2>
          <label class="visually-hidden" for="buscaArtigo">Pesquisar artigos</label><input class="form-control" type="search" id="buscaArtigo" placeholder="Buscar por palavra-chave ou autor" style="max-width:310px">
          <div class="d-flex flex-wrap gap-2" id="filtroArtigos">
            <button class="btn-chip active" data-filter="todos">Todos</button>
            <button class="btn-chip" data-filter="com-resenha"><i class="bi bi-chat-square-text" aria-hidden="true"></i> Com resenha</button>
            <?php foreach ($categorias as $cat): ?>
              <button class="btn-chip" data-filter="<?= e($cat['slug']) ?>"><?= e($cat['nome']) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (!empty($conteudoErro)): ?>
          <div class="alert alert-warning" role="alert"><?= e($conteudoErro) ?></div>
        <?php elseif (empty($artigos)): ?>
          <p class="text-soft">Ainda não há artigos publicados.</p>
        <?php endif; ?>

        <div class="row g-4" id="listaArtigos">
          <?php foreach ($artigos as $a): ?>
            <div class="col-md-6 col-lg-4 artigo reveal" data-cat="<?= e($a['slug']) ?>" data-resenhas="<?= (int) ($a['resenhas'] ?? 0) ?>" data-author="<?= e($a['autor'] ?? 'Equipe Nexos') ?>" data-search="<?= e(strip_tags($a['conteudo'])) ?>">
              <article class="card-raizes">
                <?php if (!empty($a['imagem'])): ?>
                  <?php if (!empty($a['link'])): /* foto de um site externo: se não carregar, volta ao cartão com ícone */ ?>
                    <img src="<?= e($a['imagem']) ?>" class="card-img-top" alt="" loading="lazy" width="1024" height="768" referrerpolicy="no-referrer" onerror="this.outerHTML='&lt;div class=\'card-pattern\'&gt;&lt;i class=\'bi bi-box-arrow-up-right\'&gt;&lt;/i&gt;&lt;/div&gt;'">
                  <?php else: ?>
                    <img src="<?= asset($a['imagem']) ?>" class="card-img-top" alt="<?= e($a['imagem_alt']) ?>" loading="lazy" width="1024" height="768">
                  <?php endif; ?>
                <?php else: ?>
                  <div class="card-pattern"><i class="bi <?= e($a['icone'] ?: 'bi-journal-text') ?>" aria-hidden="true"></i></div>
                <?php endif; ?>
                <div class="card-body-rz">
                  <span class="badge-cat badge-<?= e($a['slug']) ?>"><?= e($a['categoria']) ?></span>
                  <h3><?= e($a['titulo']) ?></h3>
                  <p><?= e($a['resumo']) ?></p>
                  <?php if (!empty($a['link'])): ?>
                    <p class="small text-soft mb-2">Fonte: <?= e($a['fonte']) ?></p>
                    <div class="d-flex flex-column align-items-start gap-2">
                      <a class="btn-read" style="text-decoration:none" href="<?= e($a['link']) ?>" target="_blank" rel="noopener noreferrer">Ler em <?= e($a['fonte']) ?> <i class="bi bi-box-arrow-up-right"></i></a>
                      <button class="btn-read btn-read-resenhas" data-artigo="artigo-<?= (int) $a['id_artigo'] ?>" data-artigo-id="<?= (int)$a['id_artigo'] ?>"><i class="bi bi-chat-square-text" aria-hidden="true"></i> Resenhas</button>
                    </div>
                  <?php else: ?>
                    <button class="btn-read" data-artigo="artigo-<?= (int) $a['id_artigo'] ?>" data-artigo-id="<?= (int)$a['id_artigo'] ?>">Ler artigo <i class="bi bi-arrow-right"></i></button>
                  <?php endif; ?>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Conteúdo completo dos artigos (exibido no modal) -->
        <div class="d-none">
          <?php foreach ($artigos as $a): ?>
            <?php $externo = !empty($a['link']); /* externos: o modal mostra o resumo, o link da matéria e as resenhas */ ?>
            <div id="artigo-<?= (int) $a['id_artigo'] ?>" data-id="<?= (int)$a['id_artigo'] ?>"
                 data-titulo="<?= e($a['titulo']) ?>"
                 <?php if ($externo): ?>data-externo="1"<?php endif; ?>
                 <?php if (!empty($a['imagem'])): ?>data-img="<?= $externo ? e($a['imagem']) : asset($a['imagem']) ?>"<?php endif; ?>
                 data-cat="<?= e($a['categoria']) ?>"><?= $a['conteudo'] /* HTML escrito pela equipe (ou resumo do feed, já escapado) */ ?>
              <?php if ($externo): ?>
                <p class="mb-0"><a href="<?= e($a['link']) ?>" target="_blank" rel="noopener noreferrer">Ler a matéria completa em <?= e($a['fonte']) ?> <i class="bi bi-box-arrow-up-right"></i></a></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- ===================== NOTÍCIAS ===================== -->
    <section class="section bg-sand" id="noticias">
      <div class="container">
        <div class="section-head reveal">
          <h2 class="section-title">Notícias</h2>
          <a href="#noticias" class="link-more">Ver todas <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if (empty($noticiasDestaque) && empty($noticias)): ?>
          <p class="text-soft">Ainda não há notícias publicadas.</p>
        <?php endif; ?>
        <div class="row g-4 g-lg-5">
          <?php if (!empty($noticiasDestaque)): ?>
            <div class="col-lg-6 reveal news-featured-col">
              <?php foreach ($noticiasDestaque as $d): ?>
                <a href="<?= e($d['link'] ?: '#comunidade') ?>" class="news-featured" data-search-content data-author="<?= e($d['rotulo'] ?? '') ?>"<?= $d['link'] ? ' target="_blank" rel="noopener"' : '' ?>>
                  <?php if (!empty($d['imagem'])): ?>
                    <img src="<?= $imgUrl($d['imagem']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.closest('a').remove()">
                  <?php endif; ?>
                  <div class="overlay"></div>
                  <div class="content">
                    <span class="badge-cat <?= e($d['classe_badge']) ?> align-self-start mb-3"><?= e($d['rotulo']) ?></span>
                    <h3><?= e($d['titulo']) ?></h3>
                    <p class="mb-0 opacity-75"><?= e($d['resumo']) ?></p>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="col-lg-<?= empty($noticiasDestaque) ? '12' : '6' ?> reveal">
            <?php foreach ($noticias as $n): ?>
              <?php [$dia, $mes] = dia_mes($n['data_publicacao']); ?>
              <div class="news-item" data-search-content data-author="<?= e($n['rotulo']) ?>">
                <div class="news-date"><strong><?= e($dia) ?></strong><span><?= e($mes) ?></span></div>
                <div>
                  <span class="badge-cat <?= e($n['classe_badge']) ?>"><?= e($n['rotulo']) ?></span>
                  <h3 class="mt-2"><a href="<?= e($n['link'] ?: '#') ?>"<?= $n['link'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($n['titulo']) ?></a></h3>
                  <p class="text-soft small mb-0"><?= e($n['resumo']) ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== COMUNIDADE ===================== -->
    <section class="section" id="comunidade">
      <div class="container">
        <div class="section-head reveal">
          <div>
            <span class="kicker d-block mb-2">Comunidade</span>
            <h2 class="section-title">Discussões</h2>
          </div>
          <button class="btn btn-raizes" data-bs-toggle="modal" data-bs-target="#modalTopico"><i class="bi bi-plus-lg me-2"></i>Novo tópico</button>
        </div>

        <div class="row g-4">
          <!-- Lista de tópicos -->
          <div class="col-lg-8 reveal">
            <div class="forum-card">
              <div class="forum-card-head p-3 p-md-4 d-flex flex-column flex-md-row gap-3">
                <div class="input-group">
                  <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                  <input type="search" class="form-control border-start-0" id="buscaTopico" placeholder="Buscar discussões..." aria-label="Buscar discussões">
                </div>
                <select class="form-select" id="filtroTopico" style="max-width: 240px" aria-label="Filtrar por categoria">
                  <option value="todos">Todas as categorias</option>
                  <option value="historia">História</option>
                  <option value="indigena">Povos indígenas</option>
                  <option value="educacao">Educação antirracista</option>
                  <option value="imigracao">Imigração</option>
                </select>
              </div>
              <div id="listaTopicos" data-api="<?= e(url('community')) ?>" data-profile-url="<?= e(url('auth/view')) ?>" data-upload-base="<?= e(rtrim(url(''), '/')) ?>" data-csrf="<?= e($csrfToken) ?>" data-user-id="<?= (int)($_SESSION['user']['id'] ?? 0) ?>"><!-- tópicos do banco --></div>
              <p class="text-center text-soft p-4 mb-0 d-none" id="semTopicos">Nenhuma discussão encontrada.</p>
            </div>
          </div>

          <!-- Barra lateral -->
          <div class="col-lg-4">
            <div class="forum-card p-4 mb-4 reveal">
              <h3 class="box-title mb-3">Ranking da semana</h3>
              <div id="ranking"><!-- preenchido pelo jv/script.js --></div>
            </div>
            <div class="forum-card p-4 reveal">
              <h3 class="box-title mb-3">Combinado da comunidade</h3>
              <ul class="list-unstyled rules text-soft mb-0 d-grid gap-2">
                <li>Respeite todas as pessoas e identidades.</li>
                <li>Discorde de ideias, nunca de pessoas.</li>
                <li>Cite fontes confiáveis ao compartilhar dados.</li>
                <li>Discurso de ódio é removido pela moderação.</li>
                <li>O objetivo é refletir e aprender, não punir.</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== DESAFIO ===================== -->
    <section class="section pt-0" id="desafio">
      <div class="container">
        <div class="quiz-box reveal">
          <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-5">
              <span class="kicker kicker-gold mb-3">Quiz educativo</span>
              <h2 class="mb-3">Quanto você sabe sobre a história étnico-racial do Brasil?</h2>
              <p class="opacity-75 mb-0">Leis, datas e conceitos. Cada resposta certa vale <strong class="text-gold">10 pontos</strong> no ranking.</p>
            </div>
            <div class="col-lg-7">
              <div class="quiz-panel">
                <div class="d-flex justify-content-between small opacity-75 mb-2">
                  <span id="quizContador">Carregando quiz...</span><span><span class="js-meus-pontos">0</span> pts</span>
                </div>
                <div class="progress progress-raizes mb-4"><div class="progress-bar" id="quizBarra" style="width: 25%"></div></div>
                <h3 class="mb-4" id="quizPergunta">Carregando...</h3>
                <div id="quizOpcoes"></div>
                <div class="d-flex justify-content-between align-items-center gap-3 mt-3">
                  <p class="small mb-0 opacity-75" id="quizFeedback"></p>
                  <button class="btn btn-raizes-gold d-none" id="quizProxima">Próxima <i class="bi bi-arrow-right"></i></button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== GLOSSÁRIO ===================== -->
    <section class="section bg-paper" id="glossario" style="border-top: 4px solid var(--rz-ink)">
      <div class="container">
        <div class="row g-4 g-lg-5">
          <div class="col-lg-4 reveal">
            <span class="kicker d-block mb-2">Glossário</span>
            <h2 class="section-title mb-3">Palavras para entender o debate</h2>
            <p class="text-soft">Conceitos essenciais, baseados em definições do IBGE e da UNESCO.</p>
          </div>
          <div class="col-lg-8 reveal">
            <div class="accordion accordion-raizes" id="accordionGlossario">
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#g1">Etnia</button></h3>
                <div id="g1" class="accordion-collapse collapse show" data-bs-parent="#accordionGlossario"><div class="accordion-body">Grupo de pessoas que compartilha elementos de identificação, como características culturais, sociais, históricas e linguísticas.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g2">Raça</button></h3>
                <div id="g2" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Categoria social e histórica usada para classificar pessoas por características percebidas. O IBGE usa a autodeclaração com as categorias branca, preta, parda, amarela e indígena.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g3">Diversidade étnico-racial</button></h3>
                <div id="g3" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Existência e convivência de diferentes grupos étnicos e raciais em uma sociedade, considerando suas identidades, histórias, culturas e formas de expressão.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g4">Racismo estrutural</button></h3>
                <div id="g4" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Discriminação presente nas estruturas e relações sociais, que contribui para formar e manter desigualdades.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g5">Educação antirracista</button></h3>
                <div id="g5" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Prática educacional que busca combater o racismo e valorizar os diferentes grupos étnico-raciais.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g6">Estereótipo</button></h3>
                <div id="g6" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Ideia generalizada e simplificada atribuída a determinado grupo de pessoas.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g7">Pensamento crítico</button></h3>
                <div id="g7" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Capacidade de analisar informações, questionar ideias e formar opiniões de maneira reflexiva.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g8">Gamificação</button></h3>
                <div id="g8" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Uso de elementos de jogos (pontos, rankings, desafios) em atividades que não são jogos, para estimular o engajamento.</div></div>
              </div>
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#g9">TICs</button></h3>
                <div id="g9" class="accordion-collapse collapse" data-bs-parent="#accordionGlossario"><div class="accordion-body">Tecnologias da Informação e Comunicação: ferramentas digitais para produzir, armazenar e compartilhar informações.</div></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- ===================== RODAPÉ ===================== -->
  <div class="stripe-band"></div>
  <footer class="footer">
    <div class="container">
      <div class="row g-4 g-lg-5">
        <div class="col-lg-4">
          <div class="brand mb-3">NEXOS</div>
          <p class="mb-0">Um espaço para conversar, ler e aprender sobre a diversidade étnico-racial do Brasil — com respeito e escuta. Projeto Interdisciplinar do Curso Técnico em Informática para Internet do IF Baiano, Campus Guanambi.</p>
        </div>
        <div class="col-6 col-lg-2">
          <h5>Explore</h5>
          <ul class="list-unstyled d-grid gap-2">
            <li><a href="#artigos">Artigos</a></li>
            <li><a href="#noticias">Notícias</a></li>
            <li><a href="#comunidade">Comunidade</a></li>
            <li><a href="#desafio">Desafio</a></li>
            <li><a href="#glossario">Glossário</a></li>
          </ul>
        </div>
        <div class="col-6 col-lg-3">
          <h5><a href="<?= url('sobre') ?>">Equipe</a></h5>
          <ul class="list-unstyled d-grid gap-2">
            <li>Artur Rebouças Lima Costa</li>
            <li>Enzo Vinícius da Cruz Chaves</li>
            <li>Gustavo Ribeiro Neves</li>
            <li>Jan Pedro Souza Caires</li>
          </ul>
          <h5 class="mt-4">Orientação</h5>
          <p class="mb-0">Prof. Cleiton de Miranda Brito </p>
          <p class="mb-0">Prof. Welison de Brito dos Santos Batista </p>
          <p class="mb-0">Prof. Jamile da Silva Ramos </p>
          <p class="mb-0">· Guanambi – BA</p>
        </div>
        <div class="col-lg-3">
          <h5>Combinado da comunidade</h5>
          <p class="mb-0">Discordar faz parte; desrespeitar, não. Racismo é crime no Brasil (Lei 7.716/1989). Conteúdos discriminatórios serão removidos.</p>
        </div>
      </div>
      <hr class="my-4">
      <p class="small mb-0 text-center">© 2026 Nexos · Feito com respeito à diversidade.</p>
    </div>
  </footer>

  <!-- Leitura de artigo -->
  <div class="modal fade" id="modalArtigo" tabindex="-1" aria-labelledby="modalArtigoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <span class="badge-cat badge-historia" id="modalArtigoCat"></span>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body px-4 pb-4">
          <h2 class="h3 mb-3" id="modalArtigoTitulo"></h2>
          <img src="" alt="" class="modal-article-img mb-4 d-none" id="modalArtigoImg">
          <div class="text-soft" id="modalArtigoTexto"></div>
          <div class="border-top mt-4 pt-4" id="painelResenhas" data-api="<?= e(url('community')) ?>" data-profile-url="<?= e(url('auth/view')) ?>" data-csrf="<?= e($csrfToken) ?>" data-user-id="<?= (int)($_SESSION['user']['id'] ?? 0) ?>" data-role="<?= e($_SESSION['user']['role'] ?? '') ?>">
            <h3 class="h5">Resenhas da comunidade</h3>
            <?php if (!empty($_SESSION['user']['id'])): ?>
            <form id="formResenha" class="d-grid gap-2 mb-3">
              <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="article_id" id="resenhaArtigoId">
              <label for="textoResenha" class="form-label fw-semibold">Escreva uma resenha (20 a 5000 caracteres)</label>
              <textarea class="form-control" name="text" id="textoResenha" rows="3" minlength="20" maxlength="5000" required></textarea>
              <button class="btn btn-raizes btn-sm" type="submit">Publicar resenha</button>
            </form>
            <div id="msgResenha" class="resenha-msg d-none" role="status"></div>
            <?php else: ?><p class="small text-soft mb-3">Entre na sua conta para publicar e avaliar resenhas.</p><?php endif; ?>
            <div id="listaResenhas" class="d-grid gap-3"></div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <a href="#comunidade" class="btn btn-raizes" data-bs-dismiss="modal">Debater no fórum</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Novo tópico -->
  <div class="modal fade" id="modalTopico" tabindex="-1" aria-labelledby="modalTopicoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="formTopico" novalidate data-api="<?= e(url('community')) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <div class="modal-header border-0">
          <h2 class="modal-title h3" id="modalTopicoTitulo">Nova discussão</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="topicoNome" class="form-label fw-semibold">Seu nome</label>
            <input type="text" class="form-control" id="topicoNome" value="<?= e($_SESSION['user']['name'] ?? '') ?>" readonly required maxlength="150" placeholder="Entre na sua conta para publicar">
            <div class="invalid-feedback">Entre na sua conta para publicar.</div>
          </div>
          <div class="mb-3">
            <label for="topicoTitulo" class="form-label fw-semibold">Título</label>
            <input type="text" class="form-control" id="topicoTitulo" required maxlength="120" placeholder="Sobre o que você quer conversar?">
            <div class="invalid-feedback">Escreva um título.</div>
          </div>
          <div class="mb-3">
            <label for="topicoCategoria" class="form-label fw-semibold">Categoria</label>
            <select class="form-select" id="topicoCategoria">
              <option value="historia">História</option>
              <option value="indigena">Povos indígenas</option>
              <option value="educacao" selected>Educação antirracista</option>
              <option value="imigracao">Imigração</option>
            </select>
          </div>
          <div>
            <label for="topicoTexto" class="form-label fw-semibold">Mensagem</label>
            <textarea class="form-control" id="topicoTexto" rows="4" required maxlength="600" placeholder="Compartilhe sua ideia com respeito."></textarea>
            <div class="invalid-feedback">Escreva sua mensagem.</div>
            <div class="contador-caracteres" id="topicoContador" aria-live="polite"></div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-raizes-outline" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-raizes" id="topicoEnviar">Publicar (+20 pts)</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Editar resposta -->
  <div class="modal fade" id="modalEditarResposta" tabindex="-1" aria-labelledby="modalEditarRespostaTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="formEditarResposta" novalidate>
        <div class="modal-header border-0">
          <h2 class="modal-title h3" id="modalEditarRespostaTitulo">Editar resposta</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="editRespostaTexto" class="form-label fw-semibold">Sua resposta</label>
            <textarea class="form-control" id="editRespostaTexto" rows="4" required minlength="2" maxlength="3000"></textarea>
            <div class="invalid-feedback">Escreva sua resposta (mínimo 2 caracteres).</div>
            <div class="contador-caracteres" id="editRespostaContador" aria-live="polite"></div>
          </div>
          <div class="edit-resposta-img d-none" id="editRespostaImagem">
            <img src="" alt="Imagem anexada à resposta">
            <div>
              <label for="editRespostaLegenda" class="form-label fw-semibold">Legenda da imagem</label>
              <input type="text" class="form-control" id="editRespostaLegenda" maxlength="200" placeholder="Legenda (opcional)">
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" id="editRespostaRemoverImg">
                <label class="form-check-label" for="editRespostaRemoverImg">Remover a imagem desta resposta</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-raizes-outline" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-raizes" id="editRespostaEnviar">Salvar alterações</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Entrar -->
  <div class="modal fade" id="modalEntrar" tabindex="-1" aria-labelledby="modalEntrarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="formEntrar" method="post" action="<?= url('auth/login') ?>">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <div class="modal-header border-0">
          <h2 class="modal-title h3" id="modalEntrarTitulo">Entrar no Nexos</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="entrarEmail" class="form-label fw-semibold">E-mail</label>
            <input type="email" class="form-control" id="entrarEmail" name="email" autocomplete="email" placeholder="voce@escola.edu.br" required>
          </div>
          <div class="mb-3">
            <label for="entrarSenha" class="form-label fw-semibold">Senha</label>
            <input type="password" class="form-control" id="entrarSenha" name="password" autocomplete="current-password" required>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-raizes w-100">Entrar</button>
          <p class="w-100 text-center mb-0">Ainda não tem conta? <a href="<?= url('auth/register') ?>">Cadastre-se</a>.</p>
        </div>
      </form>
    </div>
  </div>

  <!-- Aviso -->
  <div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div class="toast toast-raizes border-0" id="aviso" role="status" aria-live="polite">
      <div class="d-flex">
        <div class="toast-body" id="avisoTexto"></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>
      </div>
    </div>
  </div>

  <!-- Scripts -->
