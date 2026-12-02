(function () {
  "use strict";

  const CATEGORIAS = {
    historia: "História",
    indigena: "Povos indígenas",
    educacao: "Educação antirracista",
    imigracao: "Imigração",
  };

  /* ---------- Armazenamento ---------- */
  const store = {
    get(chave, padrao) {
      try { const v = localStorage.getItem("raizes_" + chave); return v ? JSON.parse(v) : padrao; }
      catch (e) { return padrao; }
    },
    set(chave, valor) {
      try { localStorage.setItem("raizes_" + chave, JSON.stringify(valor)); } catch (e) { /* ignorado */ }
    },
  };

  /* ---------- Utilidades ---------- */
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  function escapeHTML(texto) {
    const div = document.createElement("div");
    div.textContent = texto;
    return div.innerHTML;
  }

  function iniciais(nome) {
    return nome.replace(/[^\p{L}\s]/gu, "").trim().split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0]).join("").toUpperCase() || "?";
  }

  function aviso(mensagem) {
    $("#avisoTexto").textContent = mensagem;
    bootstrap.Toast.getOrCreateInstance($("#aviso"), { delay: 2600 }).show();
  }

  /* ---------- Pontos (gamificação) ---------- */
  let meusPontos = Number($(".js-meus-pontos")?.textContent || 0);
  function atualizarPontos(ganho, motivo) {
    if (ganho) {
      meusPontos += ganho;
      aviso(`+${ganho} pontos! ${motivo || ""}`.trim());
    }
    $$(".js-meus-pontos").forEach((el) => (el.textContent = meusPontos));
    renderRanking();
  }

  /* ---------- Fórum ---------- */
  let topicos = [];
  const forum = $("#listaTopicos"), api = forum.dataset.api, csrf = forum.dataset.csrf, userId = Number(forum.dataset.userId || 0);
  async function request(path, data) {
    let res;
    try { res = await fetch(path, data ? {method:"POST",body:(data instanceof FormData ? data : new URLSearchParams(data))} : {cache:"no-store"}); }
    catch (_) { throw new Error("Sem conexão com o servidor. Confira se o Apache e o MySQL estão ligados."); }
    const texto = await res.text();
    let body = null;
    try { body = JSON.parse(texto); } catch (_) { /* a resposta não veio em JSON */ }
    if (body === null) throw new Error(`O servidor devolveu uma resposta inesperada (HTTP ${res.status}). O erro real está no error.log do Apache, nas linhas com [nexos].`);
    if (!res.ok) throw new Error(body.error || "A operação não foi concluída.");
    return body;
  }
  const uploadBase = forum.dataset.uploadBase || "";
  function figuraResposta(r) {
    if (!r.imagem) return "";
    const src = `${uploadBase}/${r.imagem}`, legenda = r.legenda || "";
    return `<figure class="reply-figura"><button type="button" class="reply-img-btn" data-ampliar="${escapeHTML(src)}" data-legenda="${escapeHTML(legenda)}" aria-label="Ampliar imagem"><img src="${escapeHTML(src)}" alt="${escapeHTML(legenda || "Imagem enviada na resposta")}" loading="lazy"></button>${legenda ? `<figcaption>${escapeHTML(legenda)}</figcaption>` : ""}</figure>`;
  }
  function renderResposta(r) {
    const meu = userId === Number(r.id_usuario), admin = document.body.dataset.role === "administrador";
    const acoes = (meu || admin)
      ? `${meu ? `<button class="btn btn-sm btn-link p-0 me-2" data-editar-resposta="${r.id_resposta}" data-message="${encodeURIComponent(r.mensagem)}" data-caption="${encodeURIComponent(r.legenda || "")}" data-tem-imagem="${r.imagem ? 1 : 0}" data-imagem="${escapeHTML(r.imagem ? `${uploadBase}/${r.imagem}` : "")}">Editar</button>` : ""}<button class="btn btn-sm btn-link text-danger p-0" data-remover-resposta="${r.id_resposta}">Excluir</button>`
      : "";
    return `<article class="border-start border-3 ps-3 py-1"><div class="small"><a href="${forum.dataset.profileUrl}/${r.id_usuario}">${escapeHTML(r.nome_pessoa)}</a> · ${escapeHTML(r.criado_em)}</div><p class="mb-1">${escapeHTML(r.mensagem)}</p>${figuraResposta(r)}${acoes}</article>`;
  }
  // abrir = undefined alterna o painel; true/false força aberto/fechado
  async function mostrarRespostas(id, abrir) {
    const painel = forum.querySelector(`[data-replies="${id}"]`); if (!painel) return;
    if (abrir === undefined) painel.classList.toggle("d-none"); else painel.classList.toggle("d-none", !abrir);
    if (painel.classList.contains("d-none")) return;
    const rows = await request(`${api}/replies/${id}`);
    painel.querySelector("[data-reply-list]").innerHTML = rows.map(renderResposta).join("") || '<p class="small text-soft">Ainda não há respostas.</p>';
  }

  async function carregarTopicos() {
    try { topicos=await request(api+"/index"); renderTopicos(); }
    catch(err) { forum.innerHTML=`<p class="p-4 text-soft">${escapeHTML(err.message)} Aplique database/requisitos.sql para ativar o fórum.</p>`; }
  }

  function renderTopicos() {
    const busca = $("#buscaTopico").value.trim().toLowerCase();
    const filtro = $("#filtroTopico").value;
    const lista = topicos.filter((t) =>
      (filtro === "todos" || t.cat === filtro) &&
      (t.titulo.toLowerCase().includes(busca) || t.texto.toLowerCase().includes(busca))
    );

    $("#listaTopicos").innerHTML = lista.map((t, i) => {
      return `
        <div class="topic">
          ${t.foto ? `<img class="avatar avatar-photo" src="${escapeHTML(t.foto)}" alt="Foto de perfil de ${escapeHTML(t.autor)}">` : `<div class="avatar av-${(i % 4) + 1}" aria-hidden="true">${escapeHTML(iniciais(t.autor))}</div>`}
          <div class="flex-grow-1">
            <span class="badge-cat badge-${t.cat}">${CATEGORIAS[t.cat]}</span>
            <h4 class="mt-2">${escapeHTML(t.titulo)}</h4>
            <p class="text-soft small mb-2">${escapeHTML(t.texto)}</p>
            <div class="topic-meta d-flex flex-wrap gap-3 align-items-center">
              <span><i class="bi bi-person"></i> <a href="${forum.dataset.profileUrl}/${t.autorId}">${escapeHTML(t.autor)}</a></span>
              <span><i class="bi bi-clock"></i> ${escapeHTML(t.quando)}</span>
              <button class="btn btn-sm btn-raizes-outline" data-responder="${t.id}"><i class="bi bi-chat"></i> Ver e responder (${t.respostas})</button>
              ${userId === t.autorId ? `<button class="btn btn-sm btn-raizes-outline" data-editar="${t.id}">Editar</button><button class="btn btn-sm btn-outline-danger" data-remover="${t.id}">Remover</button>` : (document.body.dataset.role === "administrador" ? `<button class="btn btn-sm btn-outline-danger" data-remover="${t.id}">Moderar</button>` : "")}
            </div>
            <div class="topic-replies d-none mt-3" data-replies="${t.id}"><div class="d-grid gap-2" data-reply-list></div>${userId?`<form class="mt-3 d-grid gap-2" data-reply-form="${t.id}"><input type="hidden" name="csrf" value="${csrf}"><label class="visually-hidden" for="reply-${t.id}">Sua resposta</label><textarea class="form-control" id="reply-${t.id}" name="message" rows="2" maxlength="3000" required placeholder="Escreva uma resposta respeitosa"></textarea><div class="reply-anexo"><div class="d-flex flex-wrap align-items-center gap-2"><label class="btn-anexo" for="reply-img-${t.id}"><i class="bi bi-image" aria-hidden="true"></i> Adicionar imagem</label><input class="d-none" type="file" id="reply-img-${t.id}" name="image" accept="image/jpeg,image/png,image/webp" data-reply-image><button type="button" class="btn btn-sm btn-link p-0 d-none" data-reply-image-remove>Remover imagem</button><span class="small text-soft">JPG, PNG ou WEBP, até 3 MB</span></div><div class="reply-preview d-none" data-reply-preview><img src="" alt="Pré-visualização da imagem escolhida"><div><label class="visually-hidden" for="reply-cap-${t.id}">Legenda da imagem</label><input class="form-control" type="text" id="reply-cap-${t.id}" name="caption" maxlength="200" placeholder="Legenda da imagem (opcional)"></div></div></div><button class="btn btn-raizes btn-sm justify-self-start" type="submit">Responder</button></form>`:`<p class="small text-soft mb-0">Entre para responder.</p>`}</div>
          </div>
          <div class="topic-stats d-none d-sm-block"><strong>${t.respostas}</strong>respostas</div>
        </div>`;
    }).join("");

    $("#semTopicos").classList.toggle("d-none", lista.length > 0);
    renderEmDebate();
  }

  /* ---------- Capa: "Em debate" (4 tópicos mais recentes) ---------- */
  function renderEmDebate() {
    if (!$("#emDebate")) return;
    if (!topicos.length) {
      $("#emDebate").innerHTML = '<p class="text-soft">Ainda não há discussões. Comece uma conversa na comunidade.</p>';
      return;
    }
    $("#emDebate").innerHTML = topicos.slice(0, 4).map((t, i) => `
      <article class="debate-item">
        <span class="debate-num">${String(i + 1).padStart(2, "0")}</span>
        <div>
          <span class="badge-cat badge-${t.cat}">${CATEGORIAS[t.cat]}</span>
          <h3><a href="#comunidade">${escapeHTML(t.titulo)}</a></h3>
          <span class="debate-meta"><i class="bi bi-chat"></i> ${t.respostas} ${t.respostas === 1 ? "resposta" : "respostas"}</span>
        </div>
      </article>`).join("");
  }

  $("#listaTopicos").addEventListener("click", async (e) => {
    const reply=e.target.closest("[data-responder]"), remove=e.target.closest("[data-remover]"), edit=e.target.closest("[data-editar]");
    try {
      if(remove) { if(confirm(document.body.dataset.role==="administrador"?"Remover esta discussão pela moderação?":"Remover sua discussão?")){await request(`${api}/removeTopic/${remove.dataset.remover}`,{csrf}); await carregarTopicos();} return; }
      if(edit) { const t=topicos.find(x=>x.id===Number(edit.dataset.editar)); if(t) abrirEdicaoTopico(t); return; }
      if(reply) { await mostrarRespostas(reply.dataset.responder); return; }
      const editReply=e.target.closest('[data-editar-resposta]');if(editReply){abrirEdicaoResposta(editReply);return;}
      const removeReply=e.target.closest('[data-remover-resposta]');if(removeReply&&confirm('Excluir esta resposta?')){await request(`${api}/removeReply/${removeReply.dataset.removerResposta}`,{csrf});removeReply.closest('article').remove();}
    } catch(err){aviso(err.message);}
  });
  forum.addEventListener('submit', async e => {
    const form = e.target.closest('[data-reply-form]'); if (!form) return;
    e.preventDefault();
    const id = form.dataset.replyForm, botao = form.querySelector('[type="submit"]');
    botao.disabled = true;
    try {
      await request(`${api}/reply/${id}`, new FormData(form));
      await carregarTopicos();
      await mostrarRespostas(id, true);
      aviso("Resposta publicada.");
    } catch (err) { aviso(err.message); } finally { botao.disabled = false; }
  });

  // Imagem anexada: escolher, pré-visualizar, remover e ampliar
  function limparAnexo(form) {
    const input = form.querySelector("[data-reply-image]"), prev = form.querySelector("[data-reply-preview]");
    input.value = "";
    const img = prev.querySelector("img"); if (img.dataset.url) { URL.revokeObjectURL(img.dataset.url); img.dataset.url = ""; } img.removeAttribute("src");
    prev.querySelector("input").value = "";
    prev.classList.add("d-none"); form.querySelector("[data-reply-image-remove]").classList.add("d-none");
  }
  forum.addEventListener("change", (e) => {
    const input = e.target.closest("[data-reply-image]"); if (!input) return;
    const form = input.closest("form"), file = input.files[0];
    if (!file) { limparAnexo(form); return; }
    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) { aviso("Use uma imagem JPG, PNG ou WEBP."); limparAnexo(form); return; }
    if (file.size > 3 * 1024 * 1024) { aviso("A imagem deve ter até 3 MB."); limparAnexo(form); return; }
    const prev = form.querySelector("[data-reply-preview]"), img = prev.querySelector("img");
    if (img.dataset.url) URL.revokeObjectURL(img.dataset.url);
    img.dataset.url = URL.createObjectURL(file); img.src = img.dataset.url;
    prev.classList.remove("d-none"); form.querySelector("[data-reply-image-remove]").classList.remove("d-none");
  });
  forum.addEventListener("click", (e) => {
    const rem = e.target.closest("[data-reply-image-remove]");
    if (rem) { limparAnexo(rem.closest("form")); return; }
    const ampliar = e.target.closest("[data-ampliar]");
    if (ampliar) abrirLightbox(ampliar.dataset.ampliar, ampliar.dataset.legenda);
  });
  function abrirLightbox(src, legenda) {
    const ov = document.createElement("div");
    ov.className = "lightbox"; ov.setAttribute("role", "dialog"); ov.setAttribute("aria-label", "Imagem ampliada");
    ov.innerHTML = `<figure><img src="${escapeHTML(src)}" alt="${escapeHTML(legenda || "Imagem ampliada")}">${legenda ? `<figcaption>${escapeHTML(legenda)}</figcaption>` : ""}</figure><button type="button" class="lightbox-fechar" aria-label="Fechar">&times;</button>`;
    const fechar = () => { ov.remove(); document.removeEventListener("keydown", aoTeclar); };
    const aoTeclar = (ev) => { if (ev.key === "Escape") fechar(); };
    ov.addEventListener("click", fechar); document.addEventListener("keydown", aoTeclar);
    document.body.appendChild(ov);
  }

  $("#buscaTopico").addEventListener("input", renderTopicos);
  $("#filtroTopico").addEventListener("change", renderTopicos);

  $("#formTopico").addEventListener("submit", async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    if (!form.checkValidity()) { form.classList.add("was-validated"); return; }
    if(!userId){aviso("Entre na sua conta para publicar.");return;}
    if (edicaoTopicoId !== null) { // modo edição
      const botao = $("#topicoEnviar"); botao.disabled = true;
      try {
        await request(`${api}/updateTopic/${edicaoTopicoId}`, {csrf, title: $("#topicoTitulo").value.trim(), message: $("#topicoTexto").value.trim(), category: $("#topicoCategoria").value});
        bootstrap.Modal.getInstance($("#modalTopico")).hide();
        await carregarTopicos();
        aviso("Discussão atualizada.");
      } catch (err) { aviso(err.message); } finally { botao.disabled = false; }
      return;
    }
    request(`${api}/create`,{csrf,title:$("#topicoTitulo").value.trim(),message:$("#topicoTexto").value.trim(),category:$("#topicoCategoria").value}).then(()=>{form.reset();form.classList.remove("was-validated");bootstrap.Modal.getInstance($("#modalTopico")).hide();$("#filtroTopico").value="todos";$("#buscaTopico").value="";carregarTopicos();atualizarPontos(20,"Discussão publicada.");}).catch(err=>aviso(err.message));
  });

  $("#modalTopico").addEventListener("show.bs.modal", () => {
    if(!userId) aviso("Entre para participar do fórum.");
  });

  /* ---------- Edição de discussões e respostas (janelas no estilo do site) ---------- */
  let edicaoTopicoId = null;
  function contador(campo, alvo) {
    const atualizar = () => { alvo.textContent = `${campo.value.length} / ${campo.maxLength}`; };
    campo.addEventListener("input", atualizar); atualizar();
    return atualizar;
  }
  const atualizarContadorTopico = contador($("#topicoTexto"), $("#topicoContador"));
  const atualizarContadorResposta = contador($("#editRespostaTexto"), $("#editRespostaContador"));

  function abrirEdicaoTopico(t) {
    edicaoTopicoId = t.id;
    const form = $("#formTopico"); form.classList.remove("was-validated");
    $("#modalTopicoTitulo").textContent = "Editar discussão";
    $("#topicoEnviar").textContent = "Salvar alterações";
    $("#topicoTitulo").value = t.titulo;
    $("#topicoCategoria").value = t.cat;
    $("#topicoTexto").maxLength = 4000;
    $("#topicoTexto").value = t.texto;
    atualizarContadorTopico();
    bootstrap.Modal.getOrCreateInstance($("#modalTopico")).show();
  }
  $("#modalTopico").addEventListener("hidden.bs.modal", () => {
    if (edicaoTopicoId === null) return;
    edicaoTopicoId = null; // volta ao modo "Nova discussão"
    $("#modalTopicoTitulo").textContent = "Nova discussão";
    $("#topicoEnviar").textContent = "Publicar (+20 pts)";
    $("#topicoTexto").maxLength = 600;
    $("#formTopico").reset(); atualizarContadorTopico();
  });

  let edicaoResposta = null;
  function abrirEdicaoResposta(btn) {
    const form = $("#formEditarResposta"); form.reset(); form.classList.remove("was-validated");
    edicaoResposta = { id: btn.dataset.editarResposta, topicoId: btn.closest("[data-replies]").dataset.replies, temImagem: btn.dataset.temImagem === "1" };
    $("#editRespostaTexto").value = decodeURIComponent(btn.dataset.message);
    atualizarContadorResposta();
    const bloco = $("#editRespostaImagem");
    bloco.classList.toggle("d-none", !edicaoResposta.temImagem);
    if (edicaoResposta.temImagem) {
      bloco.querySelector("img").src = btn.dataset.imagem;
      $("#editRespostaLegenda").value = decodeURIComponent(btn.dataset.caption || "");
    }
    bootstrap.Modal.getOrCreateInstance($("#modalEditarResposta")).show();
  }
  $("#editRespostaRemoverImg").addEventListener("change", (e) => { $("#editRespostaLegenda").disabled = e.target.checked; });
  $("#formEditarResposta").addEventListener("submit", async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    if (!form.checkValidity()) { form.classList.add("was-validated"); return; }
    const botao = $("#editRespostaEnviar"); botao.disabled = true;
    try {
      const dados = { csrf, message: $("#editRespostaTexto").value.trim() };
      if (edicaoResposta.temImagem) {
        if ($("#editRespostaRemoverImg").checked) dados.remove_image = 1;
        else dados.caption = $("#editRespostaLegenda").value.trim();
      }
      await request(`${api}/updateReply/${edicaoResposta.id}`, dados);
      bootstrap.Modal.getInstance($("#modalEditarResposta")).hide();
      await carregarTopicos();
      await mostrarRespostas(edicaoResposta.topicoId, true);
      aviso("Resposta atualizada.");
    } catch (err) { aviso(err.message); } finally { botao.disabled = false; }
  });

  /* ---------- Ranking ---------- */
  function renderRanking() {
    request(api + "/ranking").then(pessoas => { $("#ranking").innerHTML = pessoas.map((p, i) => `
      <div class="rank-item ${p.eu ? "fw-semibold" : ""}">
        <span class="rank-pos">${i + 1}</span>
        ${p.foto ? `<img class="avatar rank-avatar avatar-photo" src="${escapeHTML(p.foto)}" alt="Foto de perfil de ${escapeHTML(p.nome_pessoa)}">` : `<div class="avatar rank-avatar av-${(i % 4) + 1}" aria-hidden="true">${escapeHTML(iniciais(p.nome_pessoa))}</div>`}
        <span class="flex-grow-1 small">${escapeHTML(p.nome_pessoa)}</span>
        <span class="points-pill">${p.pontos}</span>
      </div>`).join("") || '<p class="text-soft small">Participe para aparecer no ranking semanal.</p>'; }).catch(()=>{});
  }

  /* ---------- Artigos: filtro e leitura ---------- */
  $("#filtroArtigos").addEventListener("click", (e) => {
    const chip = e.target.closest("[data-filter]");
    if (!chip) return;
    $$("#filtroArtigos .btn-chip").forEach((b) => b.classList.toggle("active", b === chip));
    filtrarArtigos();
  });
  function filtrarArtigos() {
    const filter=$("#filtroArtigos .btn-chip.active")?.dataset.filter||"todos", q=$("#buscaArtigo")?.value.trim().toLocaleLowerCase('pt-BR')||"";
    $$("#listaArtigos .artigo").forEach(card=>card.classList.toggle("d-none",(filter==="com-resenha"?Number(card.dataset.resenhas||0)<1:(filter!=="todos"&&card.dataset.cat!==filter))||!(`${card.textContent} ${card.dataset.author} ${card.dataset.search}`.toLocaleLowerCase('pt-BR').includes(q))));
    $$('[data-search-content]').forEach(card=>card.classList.toggle("d-none",!(`${card.textContent} ${card.dataset.author}`.toLocaleLowerCase('pt-BR').includes(q))));
  }
  $("#buscaArtigo")?.addEventListener("input", filtrarArtigos);

  const lidos = new Set(store.get("lidos", []));
  $$("[data-artigo]").forEach((botao) => {
    botao.addEventListener("click", () => {
      const fonte = document.getElementById(botao.dataset.artigo);
      $("#modalArtigoTitulo").textContent = fonte.dataset.titulo;
      $("#modalArtigoCat").textContent = fonte.dataset.cat;
      $("#modalArtigoTexto").innerHTML = fonte.innerHTML;
      const img = $("#modalArtigoImg");
      img.referrerPolicy = "no-referrer"; img.onerror = () => img.classList.add("d-none");
      if (fonte.dataset.img) { img.src = fonte.dataset.img; img.alt = fonte.dataset.titulo; img.classList.remove("d-none"); }
      else { img.classList.add("d-none"); img.removeAttribute("src"); }
      bootstrap.Modal.getOrCreateInstance($("#modalArtigo")).show();
      const panel=$("#painelResenhas");
      if(panel && fonte.dataset.id){
        $("#resenhaArtigoId").value=fonte.dataset.id;
        $("#msgResenha")?.classList.add("d-none");
        carregarResenhas(fonte.dataset.id);
      }
      if (!lidos.has(fonte.id)) {
        lidos.add(fonte.id);
        store.set("lidos", Array.from(lidos));
        if(userId && fonte.dataset.id && !fonte.dataset.externo) request(`${api}/readArticle/${fonte.dataset.id}`,{csrf}).then(r=>{meusPontos=r.points;atualizarPontos(0);}).catch(()=>{});
        setTimeout(() => {if(userId)aviso("Leitura registrada.");}, 400);
      }
    });
  });

  function mostrarMsgResenha(texto) {
    const msg = $("#msgResenha");
    if (!msg) return;
    msg.textContent = texto;
    msg.classList.remove("d-none");
    clearTimeout(mostrarMsgResenha.t);
    mostrarMsgResenha.t = setTimeout(() => msg.classList.add("d-none"), 8000);
  }

  // "Debater no fórum": fecha a janela do artigo e só depois rola até a Comunidade
  // (com a janela aberta a página fica com a rolagem travada e o link não funcionava).
  document.querySelector('#modalArtigo a[href="#comunidade"]')?.addEventListener("click", (e) => {
    e.preventDefault();
    const modalEl = $("#modalArtigo");
    modalEl.addEventListener("hidden.bs.modal", () => {
      document.getElementById("comunidade")?.scrollIntoView({ behavior: "smooth", block: "start" });
    }, { once: true });
    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
  });

  async function carregarResenhas(id, destaqueId = null) {
    try {
      const rows=await request(`${$("#painelResenhas").dataset.api}/reviews/${id}`);
      const panel=$("#painelResenhas"), me=Number(panel.dataset.userId), admin=panel.dataset.role==="administrador";
      rows.sort((a,b)=>{const ma=Number(a.id_usuario)===me, mb=Number(b.id_usuario)===me; if(ma!==mb) return ma?-1:1; return ma?String(b.data_post).localeCompare(String(a.data_post)):0;});
      $("#listaResenhas").innerHTML=rows.map(r=>`<article class="p-3 rounded border resenha-item" data-resenha-id="${r.id_resenha}"><div class="d-flex justify-content-between gap-2"><strong><a href="${panel.dataset.profileUrl}/${r.id_usuario}">${escapeHTML(r.nome_pessoa)}</a>${Number(r.id_usuario)===me?' <span class="resenha-sua">Sua resenha</span>':''}</strong><span aria-label="Média ${Number(r.media).toFixed(1)} de 5">${"★".repeat(Math.round(r.media))}${"☆".repeat(5-Math.round(r.media))} <small>${Number(r.media).toFixed(1)} (${r.votos})</small></span></div><p class="mb-2 mt-2">${escapeHTML(r.texto)}</p><div class="resenha-acoes"><label class="small" for="nota-${r.id_resenha}">Sua nota:</label><select class="form-select" id="nota-${r.id_resenha}" data-nota="${r.id_resenha}" aria-label="Avalie de 1 a 5 estrelas"><option value="">Escolha</option>${[1,2,3,4,5].map(n=>`<option value="${n}">${n} estrela${n===1?"":"s"}</option>`).join("")}</select>${me===Number(r.id_usuario)||admin?`${me===Number(r.id_usuario)?`<button class="btn btn-resenha" data-editar-resenha="${r.id_resenha}" data-texto="${encodeURIComponent(r.texto)}">Editar</button>`:""}<button class="btn btn-resenha btn-resenha-perigo" data-apagar-resenha="${r.id_resenha}">Excluir</button>`:""}</div></article>`).join("") || '<p class="small text-soft">Ainda não há resenhas para este artigo.</p>';
      // mantém o filtro "Com resenha" em dia sem recarregar a página
      const cartao = $(`#listaArtigos [data-artigo="artigo-${id}"]`)?.closest(".artigo");
      if (cartao) { cartao.dataset.resenhas = rows.length; filtrarArtigos(); }
      // mostra a resenha recém-publicada logo abaixo do texto, com destaque
      if (destaqueId) {
        const nova = $(`#listaResenhas [data-resenha-id="${destaqueId}"]`);
        if (nova) { nova.classList.add("resenha-nova"); nova.scrollIntoView({ behavior: "smooth", block: "nearest" }); }
      }
    } catch(err) { $("#listaResenhas").innerHTML=`<p class="small text-soft">${escapeHTML(err.message)}</p>`; }
  }
  $("#listaResenhas")?.addEventListener("change", async e=>{const s=e.target.closest("[data-nota]");if(!s||!s.value)return;try{await request(`${$("#painelResenhas").dataset.api}/rate`,{csrf:$("#painelResenhas").dataset.csrf,review_id:s.dataset.nota,rating:s.value});aviso("Avaliação salva.");}catch(err){aviso(err.message);}});
  $("#listaResenhas")?.addEventListener("click",async e=>{const b=e.target.closest("[data-apagar-resenha]");if(!b||!confirm("Excluir esta resenha?"))return;try{await request(`${$("#painelResenhas").dataset.api}/removeReview/${b.dataset.apagarResenha}`,{csrf:$("#painelResenhas").dataset.csrf});carregarResenhas($("#resenhaArtigoId").value);}catch(err){aviso(err.message);}});
  $("#listaResenhas")?.addEventListener("click",async e=>{const b=e.target.closest("[data-editar-resenha]");if(!b)return;const text=prompt("Edite sua resenha:",decodeURIComponent(b.dataset.texto));if(text===null)return;try{await request(`${$("#painelResenhas").dataset.api}/updateReview/${b.dataset.editarResenha}`,{csrf:$("#painelResenhas").dataset.csrf,text});carregarResenhas($("#resenhaArtigoId").value);}catch(err){aviso(err.message);}});
  $("#formResenha")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const form = e.currentTarget; // guardado antes do await: depois dele o navegador zera e.currentTarget
    const botao = form.querySelector('[type="submit"]');
    botao.disabled = true;
    try {
      const idArtigo = $("#resenhaArtigoId").value;
      const nova = await request(`${$("#painelResenhas").dataset.api}/review`, Object.fromEntries(new FormData(form)));
      form.reset(); // limpa a caixa de texto
      $("#resenhaArtigoId").value = idArtigo;
      await carregarResenhas(idArtigo, nova.id);
      mostrarMsgResenha("Resenha publicada! Ela aparece logo abaixo, no topo da lista.");
      aviso("Resenha publicada.");
    } catch (err) { aviso(err.message); }
    finally { botao.disabled = false; }
  });

  /* ---------- Carrossel "Em alta" / "Para você" ---------- */
  $("#abasDestaques")?.addEventListener("click", (e) => {
    const aba = e.target.closest("[data-painel]");
    if (!aba) return;
    $$("#abasDestaques .btn-chip").forEach((b) => b.classList.toggle("active", b === aba));
    $$("[data-painel-destaque]").forEach((p) => p.classList.toggle("d-none", p.dataset.painelDestaque !== aba.dataset.painel));
  });
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    $$(".destaque-carousel").forEach((c) => bootstrap.Carousel.getOrCreateInstance(c).pause());
  }

  /* ---------- Desafio (quiz) ---------- */
  let PERGUNTAS = [];
  let atual = 0;

  async function carregarQuiz(){
    try {
      const resposta = await request(api + "/quiz");
      // O servidor envia {date, questions, ...}; aceitar também uma lista mantém
      // compatibilidade com versões antigas da rota.
      PERGUNTAS = Array.isArray(resposta) ? resposta : (resposta.questions || []);
      if (!PERGUNTAS.length) {
        $("#quizContador").textContent = "Quiz do dia";
        $("#quizBarra").style.width = "0%";
        $("#quizPergunta").textContent = "Nenhuma pergunta disponível hoje. Confira se as migrações do quiz foram aplicadas.";
        $("#quizOpcoes").innerHTML = "";
        $("#quizProxima").classList.add("d-none");
        return;
      }
      atual = 0;
      renderPergunta();
    }
    catch(err){$("#quizPergunta").textContent="O questionário está indisponível.";$("#quizFeedback").textContent=err.message;}
  }

  function renderPergunta() {
    const q = PERGUNTAS[atual];
    $("#quizContador").textContent = `Pergunta ${atual + 1} de ${PERGUNTAS.length}`;
    $("#quizBarra").style.width = `${((atual + 1) / PERGUNTAS.length) * 100}%`;
    $("#quizPergunta").textContent = q.p;
    $("#quizFeedback").textContent = "";
    $("#quizProxima").classList.add("d-none");
    $("#quizOpcoes").innerHTML = q.o.map((op, i) => `<button class="quiz-option" data-op="${i}">${escapeHTML(op)}</button>`).join("");
  }

  $("#quizOpcoes").addEventListener("click", async (e) => {
    const botao = e.target.closest("[data-op]");
    if (!botao) return;
    const q = PERGUNTAS[atual];
    const escolha = Number(botao.dataset.op);
    $$("#quizOpcoes .quiz-option").forEach(b=>b.disabled=true);
    try {
      const result=await request(api+"/answer",{csrf,question:q.id,choice:escolha});
      $$("#quizOpcoes .quiz-option").forEach((b,i)=>{if(i===result.correctChoice)b.classList.add("correct");});
      if(result.correct){$("#quizFeedback").textContent=userId?"Resposta certa!":"Resposta certa! Entre para registrar seus pontos.";if(userId){meusPontos=result.points;atualizarPontos(0);if(result.earned)aviso("+10 pontos! Resposta certa.");}}
      else {botao.classList.add("wrong");$("#quizFeedback").textContent="Quase! Veja a resposta correta em verde.";}
    } catch(err){$("#quizFeedback").textContent=err.message;}
    const botaoProxima = $("#quizProxima");
    botaoProxima.innerHTML = atual < PERGUNTAS.length - 1 ? 'Próxima <i class="bi bi-arrow-right"></i>' : 'Recomeçar <i class="bi bi-arrow-repeat"></i>';
    botaoProxima.classList.remove("d-none");
  });

  $("#quizProxima").addEventListener("click", () => {
    atual = (atual + 1) % PERGUNTAS.length;
    renderPergunta();
  });

  /* ---------- Entrar (demonstração) ---------- */
  /* ---------- Navbar ao rolar ---------- */
  const navbar = $("#navbar");
  const aoRolar = () => navbar.classList.toggle("scrolled", window.scrollY > 10);
  window.addEventListener("scroll", aoRolar, { passive: true });
  aoRolar();

  // Fecha o menu no celular ao clicar em um link
  $$("#menuPrincipal .nav-link").forEach((link) => {
    link.addEventListener("click", () => {
      const menu = bootstrap.Collapse.getInstance($("#menuPrincipal"));
      if (menu) menu.hide();
    });
  });

  /* ---------- Animações de entrada e contadores ---------- */
  const observer = new IntersectionObserver((entradas) => {
    entradas.forEach((entrada) => {
      if (!entrada.isIntersecting) return;
      entrada.target.classList.add("visible");
      observer.unobserve(entrada.target);
    });
  }, { threshold: 0.12 });
  $$(".reveal").forEach((el) => observer.observe(el));

  $$("[data-count]").forEach((el) => {
    const alvo = Number(el.dataset.count);
    const formatar = (n) => (alvo > 9999 ? n.toLocaleString("pt-BR").replace(/\./g, ".") : String(n));
    let inicio = null;
    const passo = (t) => {
      if (!inicio) inicio = t;
      const progresso = Math.min((t - inicio) / 1400, 1);
      el.textContent = formatar(Math.round(alvo * (1 - Math.pow(1 - progresso, 3))));
      if (progresso < 1) requestAnimationFrame(passo);
    };
    requestAnimationFrame(passo);
  });

  /* ---------- Início ---------- */
  renderTopicos();
  carregarQuiz();
  carregarTopicos();
  atualizarPontos(0);
})();
