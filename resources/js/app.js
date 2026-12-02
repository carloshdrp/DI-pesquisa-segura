/*
 * Pesquisa Segura: comportamento das telas.
 *
 * As telas conversam com os endpoints JSON que já existem no backend
 * (busca, tópicos, favoritos, grupos, histórico e compartilhamento) usando
 * `fetch` + componentes Alpine (o Alpine já vem junto com o Livewire/Flux).
 */

// ---------------------------------------------------------------------------
// Registro dos componentes (funciona antes ou depois de o Alpine iniciar)
// ---------------------------------------------------------------------------
function registrar(nome, fabrica) {
    const aplicar = () => window.Alpine.data(nome, fabrica);

    if (window.Alpine) aplicar();
    document.addEventListener('alpine:init', aplicar);
}

function registrarStore(nome, valor) {
    const aplicar = () => window.Alpine.store(nome, valor);

    if (window.Alpine) aplicar();
    document.addEventListener('alpine:init', aplicar);
}

// ---------------------------------------------------------------------------
// Cliente HTTP
// ---------------------------------------------------------------------------
function tokenCsrf() {
    // O cookie XSRF-TOKEN é sempre o mais novo (inclusive depois de login/logout).
    const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));

    if (cookie) return { 'X-XSRF-TOKEN': decodeURIComponent(cookie.split('=').slice(1).join('=')) };

    const meta = document.querySelector('meta[name="csrf-token"]')?.content;

    return meta ? { 'X-CSRF-TOKEN': meta } : {};
}

export async function api(url, { method = 'GET', corpo = null } = {}) {
    let resposta;

    try {
        resposta = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...tokenCsrf(),
                ...(corpo !== null ? { 'Content-Type': 'application/json' } : {}),
            },
            body: corpo !== null ? JSON.stringify(corpo) : null,
        });
    } catch {
        const erro = new Error('Sem conexão');
        erro.status = 0;
        throw erro;
    }

    let dados = null;

    if (resposta.status !== 204) {
        try {
            dados = await resposta.json();
        } catch {
            dados = null;
        }
    }

    if (!resposta.ok) {
        const erro = new Error(dados?.message ?? `Erro ${resposta.status}`);
        erro.status = resposta.status;
        erro.dados = dados;
        erro.retryAfter = Number(resposta.headers.get('Retry-After')) || null;
        throw erro;
    }

    return { status: resposta.status, dados };
}

function mensagemDeErro(erro) {
    if (erro.status === 422 && erro.dados?.errors) {
        const primeiro = Object.values(erro.dados.errors)[0];

        return Array.isArray(primeiro) ? primeiro[0] : String(primeiro);
    }

    if (erro.status === 0) return 'Sem conexão com o servidor. Verifique sua internet e tente de novo.';
    if (erro.status === 419) return 'Sua sessão expirou. Recarregue a página e tente de novo.';
    if (erro.status === 403) return 'Você não tem permissão para fazer isso.';
    if (erro.status === 404) return 'Este item não existe mais.';
    if (erro.status === 429) return erro.dados?.message ?? 'Muitas tentativas. Aguarde um pouco.';
    if (erro.status >= 500) return 'O servidor teve um problema. Tente novamente em instantes.';

    return erro.dados?.message ?? 'Algo deu errado. Tente novamente.';
}

/** Redireciona para o login quando a sessão acabou. Devolve true se redirecionou. */
function sessaoExpirou(erro, urlLogin) {
    if (erro.status === 401 && urlLogin) {
        window.location.href = urlLogin;

        return true;
    }

    return false;
}

// ---------------------------------------------------------------------------
// Ajudantes de formatação (usados direto nos templates)
// ---------------------------------------------------------------------------
const formatoData = new Intl.DateTimeFormat('pt-BR', { day: 'numeric', month: 'long', year: 'numeric' });
const formatoHora = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' });
const formatoCurto = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' });

const chaveDia = (data) => `${data.getFullYear()}-${data.getMonth()}-${data.getDate()}`;

const ajudantes = {
    host(url) {
        try {
            return new URL(url).hostname.replace(/^www\./, '');
        } catch {
            return '';
        }
    },

    /** Só deixa links http(s) virarem href (o índice vem de sites externos). */
    seguro(url) {
        try {
            const u = new URL(url);

            return ['http:', 'https:'].includes(u.protocol) ? u.href : '#';
        } catch {
            return '#';
        }
    },

    corCredibilidade(nota) {
        if (nota >= 8) return 'bg-brand-600 dark:bg-brand-400';
        if (nota >= 5) return 'bg-amber-500';

        return 'bg-rose-500';
    },

    rotuloCredibilidade(nota) {
        if (nota >= 8) return 'Alta';
        if (nota >= 5) return 'Média';

        return 'Baixa';
    },

    dataCurta(iso) {
        return iso ? formatoCurto.format(new Date(iso)) : '';
    },

    hora(iso) {
        return iso ? formatoHora.format(new Date(iso)) : '';
    },

    rotuloDia(iso) {
        const data = new Date(iso);
        const hoje = new Date();
        const ontem = new Date();
        ontem.setDate(hoje.getDate() - 1);

        if (chaveDia(data) === chaveDia(hoje)) return 'Hoje';
        if (chaveDia(data) === chaveDia(ontem)) return 'Ontem';

        return formatoData.format(data);
    },

    urlBusca(base, termo) {
        return `${base}?${new URLSearchParams({ q: termo })}`;
    },

    plural(n, singular, plural) {
        return `${n} ${n === 1 ? singular : plural}`;
    },
};

function tempoRestante(segundos) {
    const minutos = Math.max(1, Math.round(segundos / 60));
    const h = Math.floor(minutos / 60);
    const m = minutos % 60;

    if (h === 0) return `${m} min`;

    return m === 0 ? `${h} h` : `${h} h ${m} min`;
}

async function copiarTexto(texto) {
    try {
        await navigator.clipboard.writeText(texto);

        return true;
    } catch {
        const campo = document.createElement('textarea');
        campo.value = texto;
        campo.style.position = 'fixed';
        campo.style.opacity = '0';
        document.body.appendChild(campo);
        campo.select();

        let ok = false;

        try {
            ok = document.execCommand('copy');
        } catch {
            ok = false;
        }

        campo.remove();

        return ok;
    }
}

// ---------------------------------------------------------------------------
// Avisos (toast)
// ---------------------------------------------------------------------------
registrarStore('toast', {
    itens: [],

    mostrar(texto, tipo = 'ok', ms = 4200) {
        const id = `${Date.now()}-${Math.random()}`;

        this.itens.push({ id, texto, tipo });
        setTimeout(() => this.remover(id), ms);
    },

    ok(texto) {
        this.mostrar(texto, 'ok');
    },

    erro(texto) {
        this.mostrar(texto, 'erro', 6000);
    },

    remover(id) {
        this.itens = this.itens.filter((t) => t.id !== id);
    },
});

const toast = () => window.Alpine.store('toast');

// ---------------------------------------------------------------------------
// Tópicos mais pesquisados (home e painel)
// ---------------------------------------------------------------------------
registrar('topicos', (config) => ({
    ...ajudantes,
    urls: config.urls,
    itens: [],
    carregando: true,
    falhou: false,

    async init() {
        try {
            const { dados } = await api(this.urls.topicos);
            this.itens = dados?.data ?? [];
        } catch {
            this.falhou = true;
        } finally {
            this.carregando = false;
        }
    },
}));

// ---------------------------------------------------------------------------
// Resultados da busca
// ---------------------------------------------------------------------------
registrar('resultados', (config) => ({
    ...ajudantes,
    urls: config.urls,
    logado: config.logado,
    minimo: config.minimo,
    q: config.q ?? '',
    estado: config.q ? 'carregando' : 'vazio', // vazio | carregando | ok | erro
    itens: [],
    pag: { atual: 1, ultima: 1, total: 0 },
    erro: null,
    salvos: {},
    ocupados: {},

    init() {
        if (this.q) this.carregar(config.pagina ?? 1);
    },

    async carregar(pagina = 1) {
        const rolar = this.estado === 'ok';

        this.estado = 'carregando';
        this.erro = null;

        const params = new URLSearchParams({ q: this.q });
        if (pagina > 1) params.set('page', pagina);

        try {
            const { dados } = await api(`${this.urls.busca}?${params}`);

            this.itens = dados.data ?? [];
            this.pag = {
                atual: dados.meta?.current_page ?? 1,
                ultima: dados.meta?.last_page ?? 1,
                total: dados.meta?.total ?? this.itens.length,
            };
            this.estado = 'ok';

            const url = new URL(window.location.href);
            url.searchParams.set('q', this.q);
            pagina > 1 ? url.searchParams.set('page', pagina) : url.searchParams.delete('page');
            window.history.replaceState(null, '', url);

            if (rolar) this.$nextTick(() => this.$refs.topo?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        } catch (e) {
            this.tratarErro(e);
        }
    },

    tratarErro(e) {
        this.estado = 'erro';

        if (e.status === 422) {
            this.erro = {
                tipo: 'recusada',
                titulo: 'Não foi possível fazer esta busca',
                texto: mensagemDeErro(e),
            };
        } else if (e.status === 429) {
            const reset = e.retryAfter ? ` O contador zera à meia-noite, em cerca de ${tempoRestante(e.retryAfter)}.` : '';

            this.erro = {
                tipo: 'limite',
                titulo: 'Limite diário atingido',
                texto: `${mensagemDeErro(e)}${reset}`,
            };
        } else {
            this.erro = { tipo: 'falha', titulo: 'Não conseguimos buscar agora', texto: mensagemDeErro(e) };
        }
    },

    ir(pagina) {
        if (pagina >= 1 && pagina <= this.pag.ultima) this.carregar(pagina);
    },

    get poucosResultados() {
        return this.estado === 'ok' && this.pag.total < this.minimo;
    },

    urlDe(modelo, id) {
        return modelo.replace('__ID__', id);
    },

    async salvar(r) {
        if (!this.logado) {
            window.location.href = this.urls.login;

            return;
        }

        this.ocupados[r.id] = true;

        try {
            const { status } = await api(this.urlDe(this.urls.favorito, r.id), { method: 'PUT' });

            this.salvos[r.id] = true;
            status === 201 ? toast().ok('Salvo nos favoritos.') : toast().ok('Este resultado já estava nos seus favoritos.');
        } catch (e) {
            if (!sessaoExpirou(e, this.urls.login)) toast().erro(mensagemDeErro(e));
        } finally {
            delete this.ocupados[r.id];
        }
    },

    async desfazer(r) {
        this.ocupados[r.id] = true;

        try {
            await api(this.urlDe(this.urls.favorito, r.id), { method: 'DELETE' });

            this.salvos[r.id] = false;
            toast().ok('Removido dos favoritos.');
        } catch (e) {
            if (!sessaoExpirou(e, this.urls.login)) toast().erro(mensagemDeErro(e));
        } finally {
            delete this.ocupados[r.id];
        }
    },
}));

// ---------------------------------------------------------------------------
// Painel: histórico recente e favoritos recentes
// ---------------------------------------------------------------------------
registrar('recentes', (config) => ({
    ...ajudantes,
    urls: config.urls,
    buscas: { carregando: true, falhou: false, itens: [] },
    favoritos: { carregando: true, falhou: false, itens: [] },

    init() {
        this.buscar('buscas', this.urls.historico, 5);
        this.buscar('favoritos', this.urls.favoritos, 4);
    },

    async buscar(chave, url, limite) {
        try {
            const { dados } = await api(url);
            this[chave].itens = (dados?.data ?? []).slice(0, limite);
        } catch (e) {
            if (!sessaoExpirou(e, this.urls.login)) this[chave].falhou = true;
        } finally {
            this[chave].carregando = false;
        }
    },
}));

// ---------------------------------------------------------------------------
// Histórico de buscas
// ---------------------------------------------------------------------------
registrar('historico', (config) => ({
    ...ajudantes,
    urls: config.urls,
    estado: 'carregando', // carregando | ok | erro
    itens: [],
    pag: { atual: 1, ultima: 1, total: 0 },
    mensagemErro: '',
    ocupado: false,

    init() {
        this.carregar(1);
    },

    async carregar(pagina = 1, silencioso = false) {
        if (!silencioso) this.estado = 'carregando';

        try {
            const { dados } = await api(`${this.urls.lista}?page=${pagina}`);

            this.itens = dados.data ?? [];
            this.pag = { atual: dados.current_page, ultima: dados.last_page, total: dados.total };
            this.estado = 'ok';
        } catch (e) {
            if (sessaoExpirou(e, this.urls.login)) return;

            this.mensagemErro = mensagemDeErro(e);
            this.estado = 'erro';
        }
    },

    /** Agrupa as buscas da página por dia (Hoje, Ontem, data). */
    get dias() {
        const grupos = [];

        for (const busca of this.itens) {
            const rotulo = this.rotuloDia(busca.dt_busca);
            let grupo = grupos.find((g) => g.rotulo === rotulo);

            if (!grupo) {
                grupo = { rotulo, itens: [] };
                grupos.push(grupo);
            }

            grupo.itens.push(busca);
        }

        return grupos;
    },

    ir(pagina) {
        if (pagina >= 1 && pagina <= this.pag.ultima) {
            this.carregar(pagina);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    },

    urlRemover(busca) {
        return this.urls.remover.replace('__ID__', busca.id_busca);
    },

    async remover(busca) {
        this.ocupado = true;

        try {
            await api(this.urlRemover(busca), { method: 'DELETE' });

            toast().ok('Busca removida do histórico.');
            await this.carregar(this.pag.atual > 1 && this.itens.length === 1 ? this.pag.atual - 1 : this.pag.atual, true);
        } catch (e) {
            if (!sessaoExpirou(e, this.urls.login)) toast().erro(mensagemDeErro(e));
        } finally {
            this.ocupado = false;
        }
    },

    pedirLimpeza() {
        this.$refs.dialogoLimpar.showModal();
    },

    async limpar() {
        this.ocupado = true;

        try {
            await api(this.urls.limpar, { method: 'DELETE' });

            this.$refs.dialogoLimpar.close();
            toast().ok('Histórico limpo.');
            this.itens = [];
            this.pag = { atual: 1, ultima: 1, total: 0 };
        } catch (e) {
            if (!sessaoExpirou(e, this.urls.login)) toast().erro(mensagemDeErro(e));
        } finally {
            this.ocupado = false;
        }
    },
}));

// ---------------------------------------------------------------------------
// Favoritos, grupos e compartilhamento
// ---------------------------------------------------------------------------
registrar('favoritos', (config) => ({
    ...ajudantes,
    urls: config.urls,
    usuario: config.usuario,

    grupos: [],
    grupoAtual: null, // null = todos
    totalGeral: 0,

    estado: 'carregando', // carregando | ok | erro
    itens: [],
    pag: { atual: 1, ultima: 1, total: 0 },
    mensagemErro: '',

    novoGrupo: '',
    erroNovoGrupo: '',
    criandoGrupo: false,

    editando: false,
    nomeEdicao: '',
    erroEdicao: '',

    compartilhar: { estado: 'fechado', titulo: '', url: '', idLink: null, erro: '' },
    links: [],

    confirmacao: { titulo: '', texto: '', rotulo: 'Confirmar', acao: null, ocupado: false },

    init() {
        this.links = this.lerLinks();
        this.carregarGrupos();
        this.carregarItens(1);
    },

    // ----- dados -----------------------------------------------------------
    get grupo() {
        return this.grupos.find((g) => g.id_grupo_bookmark === this.grupoAtual) ?? null;
    },

    nomeDoGrupo(id) {
        return this.grupos.find((g) => g.id_grupo_bookmark === id)?.nm_grupo ?? '';
    },

    urlDe(modelo, id) {
        return modelo.replace('__ID__', id);
    },

    falhou(e) {
        if (sessaoExpirou(e, this.urls.login)) return;

        toast().erro(mensagemDeErro(e));
    },

    async carregarGrupos() {
        try {
            const { dados } = await api(this.urls.grupos);
            this.grupos = dados ?? [];
        } catch (e) {
            this.falhou(e);
        }
    },

    async carregarItens(pagina = 1, silencioso = false) {
        if (!silencioso) this.estado = 'carregando';

        const params = new URLSearchParams({ page: pagina });
        if (this.grupoAtual !== null) params.set('grupo', this.grupoAtual);

        try {
            const { dados } = await api(`${this.urls.lista}?${params}`);

            this.itens = dados.data ?? [];
            this.pag = { atual: dados.current_page, ultima: dados.last_page, total: dados.total };
            if (this.grupoAtual === null) this.totalGeral = dados.total;
            this.estado = 'ok';
        } catch (e) {
            if (sessaoExpirou(e, this.urls.login)) return;

            this.mensagemErro = mensagemDeErro(e);
            this.estado = 'erro';
        }
    },

    /** Atualiza o contador de "Todos" quando há um grupo selecionado. */
    async atualizarTotalGeral() {
        if (this.grupoAtual === null) return;

        try {
            const { dados } = await api(this.urls.lista);
            this.totalGeral = dados.total;
        } catch {
            // o contador só fica desatualizado; não vale incomodar a pessoa.
        }
    },

    async recarregar() {
        const alvo = this.pag.atual > 1 && this.itens.length === 1 ? this.pag.atual - 1 : this.pag.atual;

        await Promise.all([this.carregarGrupos(), this.carregarItens(alvo, true), this.atualizarTotalGeral()]);
    },

    selecionar(id) {
        this.grupoAtual = id;
        this.editando = false;
        this.carregarItens(1);
    },

    ir(pagina) {
        if (pagina >= 1 && pagina <= this.pag.ultima) {
            this.carregarItens(pagina);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    },

    // ----- grupos ----------------------------------------------------------
    async criarGrupo() {
        const nome = this.novoGrupo.trim();

        if (!nome) {
            this.erroNovoGrupo = 'Dê um nome ao grupo.';

            return;
        }

        this.criandoGrupo = true;
        this.erroNovoGrupo = '';

        try {
            const { dados } = await api(this.urls.grupos, { method: 'POST', corpo: { nm_grupo: nome } });

            this.novoGrupo = '';
            await this.carregarGrupos();
            toast().ok(`Grupo “${dados.nm_grupo}” criado.`);
            this.selecionar(dados.id_grupo_bookmark);
        } catch (e) {
            if (e.status === 422) this.erroNovoGrupo = mensagemDeErro(e);
            else this.falhou(e);
        } finally {
            this.criandoGrupo = false;
        }
    },

    comecarEdicao() {
        this.nomeEdicao = this.grupo?.nm_grupo ?? '';
        this.erroEdicao = '';
        this.editando = true;
        this.$nextTick(() => this.$refs.campoEdicao?.focus());
    },

    async salvarEdicao() {
        const nome = this.nomeEdicao.trim();

        if (!nome) {
            this.erroEdicao = 'O nome não pode ficar vazio.';

            return;
        }

        try {
            await api(this.urlDe(this.urls.grupo, this.grupoAtual), { method: 'PUT', corpo: { nm_grupo: nome } });

            this.editando = false;
            await this.carregarGrupos();
            toast().ok('Grupo renomeado.');
        } catch (e) {
            if (e.status === 422) this.erroEdicao = mensagemDeErro(e);
            else this.falhou(e);
        }
    },

    pedirExclusaoGrupo() {
        const grupo = this.grupo;

        this.pedirConfirmacao({
            titulo: `Excluir o grupo “${grupo.nm_grupo}”?`,
            texto: 'Os favoritos deste grupo continuam salvos, apenas ficam sem grupo.',
            rotulo: 'Excluir grupo',
            acao: async () => {
                await api(this.urlDe(this.urls.grupo, grupo.id_grupo_bookmark), { method: 'DELETE' });

                toast().ok('Grupo excluído.');
                this.grupoAtual = null;
                await Promise.all([this.carregarGrupos(), this.carregarItens(1, true)]);
            },
        });
    },

    // ----- favoritos -------------------------------------------------------
    async mover(favorito, idGrupo) {
        if (favorito.id_grupo_bookmark === idGrupo) return;

        try {
            await api(this.urlDe(this.urls.mover, favorito.id_bookmark), {
                method: 'PATCH',
                corpo: { id_grupo_bookmark: idGrupo },
            });

            toast().ok(idGrupo === null ? 'Favorito tirado do grupo.' : `Movido para “${this.nomeDoGrupo(idGrupo)}”.`);
            favorito.id_grupo_bookmark = idGrupo;
            await this.recarregar();
        } catch (e) {
            this.falhou(e);
        }
    },

    async remover(favorito) {
        try {
            await api(this.urlDe(this.urls.desfavoritar, favorito.id_pagina_indexada), { method: 'DELETE' });

            toast().ok('Removido dos favoritos.');
            await this.recarregar();
        } catch (e) {
            this.falhou(e);
        }
    },

    // ----- confirmação genérica -------------------------------------------
    pedirConfirmacao({ titulo, texto, rotulo, acao }) {
        this.confirmacao = { titulo, texto, rotulo, acao, ocupado: false };
        this.$refs.dialogoConfirmar.showModal();
    },

    async confirmar() {
        this.confirmacao.ocupado = true;

        try {
            await this.confirmacao.acao();
            this.$refs.dialogoConfirmar.close();
        } catch (e) {
            this.$refs.dialogoConfirmar.close();
            this.falhou(e);
        } finally {
            this.confirmacao.ocupado = false;
        }
    },

    // ----- compartilhamento -----------------------------------------------
    get chaveLinks() {
        return `ps.links.${this.usuario}`;
    },

    lerLinks() {
        try {
            const lista = JSON.parse(window.localStorage.getItem(this.chaveLinks) ?? '[]');

            return Array.isArray(lista) ? lista : [];
        } catch {
            return [];
        }
    },

    guardarLinks() {
        try {
            window.localStorage.setItem(this.chaveLinks, JSON.stringify(this.links));
        } catch {
            // armazenamento indisponível: os links só não ficam listados depois.
        }
    },

    async criarLink(corpo, titulo, tipo) {
        this.compartilhar = { estado: 'criando', titulo, url: '', idLink: null, erro: '' };
        this.$refs.dialogoCompartilhar.showModal();

        try {
            const { dados } = await api(this.urls.compartilhar, { method: 'POST', corpo });
            const id = dados.link.id_link_compartilhamento;

            this.compartilhar = { estado: 'pronto', titulo, url: dados.url, idLink: id, erro: '' };
            this.links.unshift({ id, url: dados.url, rotulo: titulo, tipo, criadoEm: new Date().toISOString() });
            this.guardarLinks();
        } catch (e) {
            if (sessaoExpirou(e, this.urls.login)) return;

            this.compartilhar = { estado: 'erro', titulo, url: '', idLink: null, erro: mensagemDeErro(e) };
        }
    },

    compartilharFavorito(favorito) {
        this.criarLink({ id_bookmark: favorito.id_bookmark }, favorito.pagina_indexada.ds_titulo, 'favorito');
    },

    compartilharGrupo() {
        this.criarLink({ id_grupo_bookmark: this.grupoAtual }, this.grupo.nm_grupo, 'grupo');
    },

    async copiar(url) {
        (await copiarTexto(url)) ? toast().ok('Link copiado.') : toast().erro('Não consegui copiar. Selecione o link e copie manualmente.');
    },

    async revogar(idLink) {
        try {
            await api(this.urlDe(this.urls.revogar, idLink), { method: 'DELETE' });

            this.links = this.links.filter((l) => l.id !== idLink);
            this.guardarLinks();

            if (this.compartilhar.idLink === idLink) this.compartilhar = { ...this.compartilhar, estado: 'revogado', url: '' };

            toast().ok('Link revogado. Ele não abre mais.');
        } catch (e) {
            if (e.status === 403 || e.status === 404) {
                this.links = this.links.filter((l) => l.id !== idLink);
                this.guardarLinks();
            }

            this.falhou(e);
        }
    },

    abrirLinks() {
        this.$refs.dialogoLinks.showModal();
    },
}));
