<?php
// Fontes (RSS/Atom) e regras de filtro do tema "diversidade étnico-racial".
// 'tipo' => 'noticia' vai para a seção Notícias; 'tipo' => 'artigo' vai para a seção Artigos.
// 'prioridade': 3 = veículos de maior peso (nacionais e internacionais), 2 = bons veículos, 1 = demais.
// Fontes de prioridade maior são lidas primeiro, têm preferência nos destaques e aparecem antes na lista.
// Feeds que falharem (endereço errado, site fora do ar) são apenas ignorados.
return [
    'feeds' => [
        // ===== Notícias: internacionais de peso =====
        ['nome' => 'BBC News Brasil', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.bbci.co.uk/portuguese/rss.xml'],
        ['nome' => 'BBC News', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.bbci.co.uk/news/world/rss.xml'],
        ['nome' => 'BBC News', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.bbci.co.uk/news/world/africa/rss.xml'],
        ['nome' => 'BBC News', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.bbci.co.uk/news/world/us_and_canada/rss.xml'],
        ['nome' => 'The Guardian', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.theguardian.com/world/rss'],
        ['nome' => 'The Guardian', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.theguardian.com/us-news/rss'],
        ['nome' => 'The Guardian', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.theguardian.com/world/americas/rss'],
        ['nome' => 'The Guardian', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.theguardian.com/world/africa/rss'],
        ['nome' => 'The Guardian', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.theguardian.com/global-development/rss'],
        ['nome' => 'The New York Times', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://rss.nytimes.com/services/xml/rss/nyt/World.xml'],
        ['nome' => 'The New York Times', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://rss.nytimes.com/services/xml/rss/nyt/Americas.xml'],
        ['nome' => 'The New York Times', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://rss.nytimes.com/services/xml/rss/nyt/US.xml'],
        ['nome' => 'Al Jazeera', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.aljazeera.com/xml/rss/all.xml'],
        ['nome' => 'NPR', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.npr.org/1001/rss.xml'],
        ['nome' => 'France 24', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'http://www.france24.com/en/top-stories/rss'],
        ['nome' => 'The Washington Post', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'http://feeds.washingtonpost.com/rss/world'],
        ['nome' => 'DW Brasil', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://rss.dw.com/xml/rss-br-all'],
        ['nome' => 'El País Brasil', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.elpais.com/mrss-s/pages/ep/site/brasil.elpais.com/portada'],
        ['nome' => 'ONU News', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://news.un.org/feed/subscribe/pt/news/all/rss.xml'],

        // ===== Notícias: nacionais de peso =====
        ['nome' => 'Folha de S.Paulo', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.folha.uol.com.br/emcimadahora/rss091.xml'],
        ['nome' => 'Folha de S.Paulo', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.folha.uol.com.br/cotidiano/rss091.xml'],
        ['nome' => 'Folha de S.Paulo', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://feeds.folha.uol.com.br/mundo/rss091.xml'],
        ['nome' => 'g1', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://g1.globo.com/rss/g1/'],
        ['nome' => 'g1', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://g1.globo.com/rss/g1/educacao/'],
        ['nome' => 'Nexo Jornal', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.nexojornal.com.br/rss.xml'],
        ['nome' => 'CNN Brasil', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://www.cnnbrasil.com.br/feed/'],
        ['nome' => 'UOL', 'tipo' => 'noticia', 'prioridade' => 3, 'url' => 'https://rss.uol.com.br/feed/noticias.xml'],

        // ===== Notícias: agências e veículos especializados =====
        ['nome' => 'Agência Brasil', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://agenciabrasil.ebc.com.br/feed/ultimasnoticias/feed.xml'],
        ['nome' => 'Agência Brasil', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://agenciabrasil.ebc.com.br/rss/direitos-humanos/feed.xml'],
        ['nome' => 'Agência Brasil', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://agenciabrasil.ebc.com.br/rss/educacao/feed.xml'],
        ['nome' => 'Brasil de Fato', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://www.brasildefato.com.br/feed/'],
        ['nome' => 'Carta Capital', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://www.cartacapital.com.br/feed/'],
        ['nome' => 'Agência Pública', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://apublica.org/feed/'],
        ['nome' => 'The Intercept Brasil', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://www.intercept.com.br/feed/'],
        ['nome' => 'Ponte Jornalismo', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://ponte.org/feed/'],
        ['nome' => 'Alma Preta', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://almapreta.com.br/feed/'],
        ['nome' => 'Mundo Negro', 'tipo' => 'noticia', 'prioridade' => 2, 'url' => 'https://mundonegro.inf.br/feed/'],

        // ===== Artigos: ciência, universidades e análise =====
        ['nome' => 'SciELO em Perspectiva', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://blog.scielo.org/feed/'],
        ['nome' => 'SciELO Humanas', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://humanas.blog.scielo.org/feed/'],
        ['nome' => 'Pesquisa FAPESP', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://revistapesquisa.fapesp.br/feed/'],
        ['nome' => 'Jornal da USP', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://jornal.usp.br/feed/'],
        ['nome' => 'The Conversation Brasil', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://theconversation.com/br/articles.atom'],
        ['nome' => 'The New York Times', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://rss.nytimes.com/services/xml/rss/nyt/Opinion.xml'],
        ['nome' => 'The New York Times', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://rss.nytimes.com/services/xml/rss/nyt/Education.xml'],
        ['nome' => 'The New York Times', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://rss.nytimes.com/services/xml/rss/nyt/Books/Review.xml'],
        ['nome' => 'The Guardian', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://www.theguardian.com/commentisfree/rss'],
        ['nome' => 'ProPublica', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://www.propublica.org/feeds/propublica/main'],
        ['nome' => 'The Atlantic', 'tipo' => 'artigo', 'prioridade' => 3, 'url' => 'https://www.theatlantic.com/feed/all/'],
        ['nome' => 'Geledés', 'tipo' => 'artigo', 'prioridade' => 2, 'url' => 'https://www.geledes.org.br/feed/'],
        ['nome' => 'Politize', 'tipo' => 'artigo', 'prioridade' => 2, 'url' => 'https://www.politize.com.br/feed/'],
    ],

    // --- Filtro (as palavras são comparadas sem acento e sem diferenciar maiúsculas) ---
    // Basta UM destes termos para a matéria entrar:
    'termos_fortes' => [
        'racismo', 'racista', 'antirracis', 'racial', 'raciais',
        'consciencia negra', 'movimento negro', 'populacao negra', 'mulheres negras', 'jovens negros',
        'genocidio negro', 'zumbi dos palmares', 'lei de cotas',
        'quilomb', 'afro-brasileir', 'afrobrasileir', 'afrodescend',
        'povo indigena', 'povos indigenas', 'terra indigena', 'terras indigenas',
        'xenofob', '10.639', '11.645',
        // inglês / espanhol (fontes internacionais)
        'racism', 'racist', 'antiracis', 'anti-racis', 'african american', 'black americans',
        'black history', 'indigenous people', 'indigenous peoples', 'xenophob', 'reparations',
        'racismo', 'pueblos indigenas', 'afrodescendiente',
    ],
    // Termos que sozinhos são ambíguos: só valem se aparecerem pelo menos N diferentes juntos.
    'termos_fracos' => [
        'indigena', 'negro', 'negra', 'imigrante', 'refugiad', 'migrante', 'cigano',
        'discriminacao', 'preconceito', 'diversidade', 'etnia', 'etnico',
        'escravidao', 'escravizad', 'africano', 'africana', 'afro',
        // inglês / espanhol
        'indigenous', 'black', 'immigrant', 'refugee', 'migrant', 'discrimination', 'prejudice',
        'diversity', 'ethnic', 'slavery', 'enslaved', 'african', 'segregation',
        'indigena', 'inmigrante', 'discriminacion', 'esclavitud',
    ],
    'minimo_termos_fracos' => 2,
    // Expressões que NÃO contam como termo fraco ("rio negro", "mercado negro"...).
    'ignorar' => [
        'mercado negro', 'buraco negro', 'black friday', 'sexta-feira negra', 'rio negro',
        'mar negro', 'lista negra', 'ouro negro', 'magia negra', 'humor negro', 'caixa-preta',
        'black friday', 'black hole', 'black sea', 'black market', 'black box', 'blackout', 'black swan',
    ],

    // Idade máxima das matérias, em dias, por tipo.
    'max_dias' => ['noticia' => 60, 'artigo' => 365],
    // Máximo de itens novos gravados por rodada, por tipo.
    'por_execucao' => ['noticia' => 18, 'artigo' => 14],
    // Máximo de itens novos por fonte em cada rodada (impede que uma fonte ocupe todas as vagas).
    'por_feed' => ['noticia' => 2, 'artigo' => 2],
    // Quando houver pelo menos N artigos externos, os artigos fixos da equipe (sem link) ficam
    // ocultos (continuam no banco). Use 0 para sempre mostrar os fixos junto com os externos.
    'ocultar_fixos_com_externos' => 3,
    // Para a visita não ficar esperando demais: para de baixar feeds depois desse tempo.
    'tempo_max_segundos' => 25,
];
