<x-layouts::app title="Favoritos">
    <div
        x-data="favoritos({
            usuario: {{ (int) auth()->user()->id_usuario }},
            urls: {
                lista: @js(route('bookmarks.index', absolute: false)),
                grupos: @js(route('grupos.index', absolute: false)),
                grupo: @js(route('grupos.update', ['grupo' => '__ID__'], false)),
                mover: @js(route('bookmarks.grupo.update', ['bookmark' => '__ID__'], false)),
                desfavoritar: @js(route('bookmarks.desfavoritar', ['pagina' => '__ID__'], false)),
                compartilhar: @js(route('compartilhamentos.store', absolute: false)),
                revogar: @js(route('compartilhamentos.destroy', ['link' => '__ID__'], false)),
                login: @js(route('login', absolute: false)),
            },
        })"
        class="mx-auto w-full max-w-6xl"
    >
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="ps-eyebrow">Sua biblioteca</p>
                <h1 class="mt-2 font-display text-4xl font-medium tracking-tight">Favoritos</h1>
                <p class="mt-2 text-ps-muted">Guarde o que for útil, organize em grupos e compartilhe por link.</p>
            </div>

            <button type="button" class="ps-btn ps-btn-outline ps-btn-sm" x-on:click="abrirLinks()">
                <flux:icon.link class="size-4" /> Links compartilhados
                <span class="ps-badge" x-show="links.length > 0" x-text="links.length"></span>
            </button>
        </header>

        <div class="mt-8 grid gap-8 lg:grid-cols-[16rem_1fr] lg:items-start">
            {{-- Grupos --}}
            <aside class="lg:sticky lg:top-24" aria-label="Grupos">
                <h2 class="mb-2 text-xs font-semibold tracking-[0.14em] text-ps-faint uppercase">Grupos</h2>

                <ul class="flex gap-2 overflow-x-auto pb-2 lg:flex-col lg:gap-1 lg:overflow-visible lg:pb-0">
                    <li class="shrink-0">
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-start text-sm transition"
                            :class="grupoAtual === null ? 'bg-brand-100 font-semibold text-brand-900 dark:bg-brand-900/60 dark:text-brand-100' : 'text-ps-muted hover:bg-ps-sunken hover:text-ps-ink'"
                            :aria-current="grupoAtual === null ? 'true' : null"
                            x-on:click="selecionar(null)"
                        >
                            <flux:icon.rectangle-stack class="size-4" />
                            <span class="flex-1">Todos</span>
                            <span class="text-xs tabular-nums opacity-70" x-text="totalGeral"></span>
                        </button>
                    </li>

                    <template x-for="g in grupos" :key="g.id_grupo_bookmark">
                        <li class="shrink-0">
                            <button
                                type="button"
                                class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-start text-sm transition"
                                :class="grupoAtual === g.id_grupo_bookmark ? 'bg-brand-100 font-semibold text-brand-900 dark:bg-brand-900/60 dark:text-brand-100' : 'text-ps-muted hover:bg-ps-sunken hover:text-ps-ink'"
                                :aria-current="grupoAtual === g.id_grupo_bookmark ? 'true' : null"
                                x-on:click="selecionar(g.id_grupo_bookmark)"
                            >
                                <flux:icon.folder class="size-4" />
                                <span class="max-w-40 flex-1 truncate lg:max-w-none" x-text="g.nm_grupo"></span>
                                <span class="text-xs tabular-nums opacity-70" x-text="g.bookmarks_count"></span>
                            </button>
                        </li>
                    </template>
                </ul>

                <form class="mt-4" x-on:submit.prevent="criarGrupo()">
                    <label for="novo-grupo" class="mb-1.5 block text-sm font-medium">Novo grupo</label>
                    <div class="flex gap-2">
                        <input
                            id="novo-grupo"
                            type="text"
                            class="ps-input py-2"
                            maxlength="150"
                            placeholder="Ex.: TCC, Artigos de IA"
                            autocomplete="off"
                            x-model="novoGrupo"
                            x-on:input="erroNovoGrupo = ''"
                            :aria-invalid="erroNovoGrupo ? 'true' : 'false'"
                        >
                        <button type="submit" class="ps-btn ps-btn-primary px-3" x-bind:disabled="criandoGrupo" aria-label="Criar grupo">
                            <flux:icon.plus class="size-4" />
                        </button>
                    </div>
                    <p class="mt-1.5 text-sm text-rose-700 dark:text-rose-300" x-show="erroNovoGrupo" x-cloak x-text="erroNovoGrupo" role="alert"></p>
                </form>
            </aside>

            {{-- Lista --}}
            <section aria-live="polite">
                {{-- Cabeçalho do grupo selecionado --}}
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3" x-show="grupo" x-cloak>
                    <div class="min-w-0" x-show="! editando">
                        <h2 class="truncate font-display text-2xl font-semibold" x-text="grupo?.nm_grupo"></h2>
                        <p class="text-sm text-ps-muted" x-text="plural(pag.total, 'favorito', 'favoritos')"></p>
                    </div>

                    <form class="flex min-w-0 flex-1 items-start gap-2" x-show="editando" x-on:submit.prevent="salvarEdicao()" x-on:keydown.escape="editando = false">
                        <div class="min-w-0 flex-1">
                            <label for="nome-edicao" class="sr-only">Nome do grupo</label>
                            <input id="nome-edicao" x-ref="campoEdicao" type="text" class="ps-input py-2" maxlength="150" x-model="nomeEdicao" x-on:input="erroEdicao = ''">
                            <p class="mt-1 text-sm text-rose-700 dark:text-rose-300" x-show="erroEdicao" x-text="erroEdicao" role="alert"></p>
                        </div>
                        <button type="submit" class="ps-btn ps-btn-primary">Salvar</button>
                        <button type="button" class="ps-btn ps-btn-ghost" x-on:click="editando = false">Cancelar</button>
                    </form>

                    <div class="flex items-center gap-1" x-show="! editando">
                        <button type="button" class="ps-btn ps-btn-ghost ps-btn-sm" x-on:click="comecarEdicao()"><flux:icon.pencil class="size-4" /> Renomear</button>
                        <button type="button" class="ps-btn ps-btn-ghost ps-btn-sm" x-on:click="compartilharGrupo()"><flux:icon.share class="size-4" /> Compartilhar</button>
                        <button type="button" class="ps-btn ps-btn-danger ps-btn-sm" x-on:click="pedirExclusaoGrupo()"><flux:icon.trash class="size-4" /> Excluir</button>
                    </div>
                </div>

                <p class="mb-5 text-sm text-ps-muted" x-show="! grupo && estado === 'ok' && pag.total > 0" x-cloak x-text="plural(pag.total, 'favorito salvo', 'favoritos salvos')"></p>

                {{-- Carregando --}}
                <div x-show="estado === 'carregando'" class="space-y-4" aria-busy="true">
                    <p class="sr-only">Carregando favoritos…</p>
                    @foreach (range(1, 3) as $i)
                        <div class="ps-card space-y-3 p-5" aria-hidden="true">
                            <div class="ps-skeleton h-3 w-28"></div>
                            <div class="ps-skeleton h-6 w-3/4"></div>
                            <div class="ps-skeleton h-4 w-full"></div>
                        </div>
                    @endforeach
                </div>

                {{-- Erro --}}
                <div x-show="estado === 'erro'" x-cloak class="ps-card flex flex-col items-center px-6 py-12 text-center" role="alert">
                    <flux:icon.exclamation-triangle class="size-8 text-rose-600 dark:text-rose-300" />
                    <h2 class="mt-4 font-display text-xl font-semibold">Não foi possível carregar os favoritos</h2>
                    <p class="mt-1 text-ps-muted" x-text="mensagemErro"></p>
                    <button type="button" class="ps-btn ps-btn-primary mt-5" x-on:click="carregarItens(pag.atual)"><flux:icon.arrow-path class="size-4" /> Tentar de novo</button>
                </div>

                {{-- Vazio --}}
                <div x-show="estado === 'ok' && itens.length === 0" x-cloak class="ps-card flex flex-col items-center px-6 py-14 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300"><flux:icon.star class="size-7" /></span>
                    <h2 class="mt-5 font-display text-2xl font-semibold" x-text="grupo ? 'Este grupo está vazio' : 'Nenhum favorito ainda'"></h2>
                    <p class="mt-2 max-w-sm text-ps-muted" x-text="grupo ? 'Abra o menu “Mover” em um favorito para colocá-lo aqui.' : 'Ao pesquisar, toque em “Salvar” nos resultados que quiser guardar.'"></p>
                    <a href="{{ route('home') }}" class="ps-btn ps-btn-primary mt-6" x-show="! grupo">Fazer uma busca</a>
                </div>

                {{-- Favoritos --}}
                <ul class="space-y-4" x-show="estado === 'ok' && itens.length > 0" x-cloak>
                    <template x-for="f in itens" :key="f.id_bookmark">
                        <li>
                            <article class="ps-card p-5 sm:p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="flex min-w-0 items-center gap-1.5 text-xs text-ps-faint">
                                        <flux:icon.globe-alt class="size-3.5 shrink-0" />
                                        <span class="truncate" x-text="host(f.pagina_indexada.ds_url)"></span>
                                    </p>
                                    <span class="ps-badge shrink-0" x-show="f.id_grupo_bookmark" x-cloak>
                                        <flux:icon.folder class="size-3.5" />
                                        <span class="max-w-32 truncate" x-text="nomeDoGrupo(f.id_grupo_bookmark)"></span>
                                    </span>
                                </div>

                                <h3 class="mt-1.5 font-display text-xl leading-snug font-semibold text-pretty">
                                    <a
                                        class="text-brand-800 decoration-brand-700/30 underline-offset-4 hover:underline dark:text-brand-200"
                                        :href="seguro(f.pagina_indexada.ds_url)"
                                        target="_blank"
                                        rel="noopener noreferrer nofollow"
                                        x-text="f.pagina_indexada.ds_titulo"
                                    ></a>
                                </h3>

                                <p class="mt-2 line-clamp-2 text-[0.95rem] leading-relaxed text-ps-muted" x-show="f.pagina_indexada.ds_resumo" x-text="f.pagina_indexada.ds_resumo"></p>

                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ps-line pt-3">
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ps-muted">
                                        <template x-if="f.pagina_indexada.fonte">
                                            <span class="inline-flex items-center gap-2" :title="`Credibilidade ${rotuloCredibilidade(f.pagina_indexada.fonte.nr_credibilidade).toLowerCase()} (${f.pagina_indexada.fonte.nr_credibilidade}/10)`">
                                                <span class="font-medium text-ps-ink" x-text="f.pagina_indexada.fonte.nm_fonte"></span>
                                                <span class="ps-meter" role="img" :aria-label="`Credibilidade ${f.pagina_indexada.fonte.nr_credibilidade} de 10`">
                                                    <span :class="corCredibilidade(f.pagina_indexada.fonte.nr_credibilidade)" :style="`width: ${f.pagina_indexada.fonte.nr_credibilidade * 10}%`"></span>
                                                </span>
                                                <span x-text="`${f.pagina_indexada.fonte.nr_credibilidade}/10`"></span>
                                            </span>
                                        </template>
                                        <span x-text="`Salvo em ${dataCurta(f.dt_criacao)}`"></span>
                                    </div>

                                    <div class="flex items-center gap-1">
                                        {{-- Mover para grupo --}}
                                        <div class="relative" x-data="{ aberto: false }" x-on:click.outside="aberto = false" x-on:keydown.escape="aberto = false">
                                            <button type="button" class="ps-btn ps-btn-ghost ps-btn-sm" x-on:click="aberto = ! aberto" :aria-expanded="aberto">
                                                <flux:icon.folder class="size-4" /> Mover
                                                <flux:icon.chevron-down class="size-3.5" />
                                            </button>

                                            <div
                                                x-show="aberto"
                                                x-cloak
                                                x-transition.opacity
                                                class="absolute end-0 bottom-full z-20 mb-1 w-56 rounded-xl border border-ps-line bg-ps-surface p-1 shadow-xl sm:bottom-auto sm:top-full sm:mt-1 sm:mb-0"
                                            >
                                                <button type="button" class="ps-menu-item" x-on:click="aberto = false; mover(f, null)">
                                                    <span class="w-4"><flux:icon.check class="size-4" x-show="f.id_grupo_bookmark === null" /></span>
                                                    Sem grupo
                                                </button>
                                                <template x-for="g in grupos" :key="g.id_grupo_bookmark">
                                                    <button type="button" class="ps-menu-item" x-on:click="aberto = false; mover(f, g.id_grupo_bookmark)">
                                                        <span class="w-4 shrink-0"><flux:icon.check class="size-4" x-show="f.id_grupo_bookmark === g.id_grupo_bookmark" /></span>
                                                        <span class="truncate" x-text="g.nm_grupo"></span>
                                                    </button>
                                                </template>
                                                <p class="px-3 py-2 text-xs text-ps-faint" x-show="grupos.length === 0">Crie um grupo na coluna ao lado para organizar.</p>
                                            </div>
                                        </div>

                                        <button type="button" class="ps-icon-btn" x-on:click="compartilharFavorito(f)" aria-label="Compartilhar" title="Compartilhar">
                                            <flux:icon.share class="size-4" />
                                        </button>

                                        <button type="button" class="ps-icon-btn hover:text-rose-700 dark:hover:text-rose-300" x-on:click="remover(f)" aria-label="Remover dos favoritos" title="Remover dos favoritos">
                                            <flux:icon.trash class="size-4" />
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </li>
                    </template>
                </ul>

                <div class="mt-6" x-show="estado === 'ok'" x-cloak>
                    <x-paginacao />
                </div>
            </section>
        </div>

        {{-- Compartilhar --}}
        <dialog x-ref="dialogoCompartilhar" class="ps-dialog" x-on:click="if ($event.target === $el) $el.close()">
            <div class="p-6">
                <h2 class="font-display text-xl font-semibold">Compartilhar</h2>
                <p class="mt-1 truncate text-sm text-ps-muted" x-text="compartilhar.titulo"></p>

                <div class="mt-5" x-show="compartilhar.estado === 'criando'">
                    <div class="ps-skeleton h-11 w-full rounded-xl"></div>
                    <p class="sr-only">Criando link…</p>
                </div>

                <div class="mt-5" x-show="compartilhar.estado === 'pronto'" x-cloak>
                    <label for="link-criado" class="mb-1.5 block text-sm font-medium">Link público (somente leitura)</label>
                    <div class="flex gap-2">
                        <input id="link-criado" type="text" readonly class="ps-input py-2 text-sm" :value="compartilhar.url" x-on:focus="$el.select()">
                        <button type="button" class="ps-btn ps-btn-primary" x-on:click="copiar(compartilhar.url)"><flux:icon.clipboard class="size-4" /> Copiar</button>
                    </div>
                    <p class="mt-3 text-sm text-ps-muted">Qualquer pessoa com este link consegue ver. Você pode revogá-lo quando quiser.</p>
                    <button type="button" class="ps-btn ps-btn-danger ps-btn-sm mt-3" x-on:click="revogar(compartilhar.idLink)"><flux:icon.no-symbol class="size-4" /> Revogar link</button>
                </div>

                <p class="mt-5 text-sm text-ps-muted" x-show="compartilhar.estado === 'revogado'" x-cloak>Link revogado: ele não abre mais.</p>
                <p class="mt-5 text-sm text-rose-700 dark:text-rose-300" x-show="compartilhar.estado === 'erro'" x-cloak x-text="compartilhar.erro" role="alert"></p>

                <div class="mt-6 flex justify-end">
                    <button type="button" class="ps-btn ps-btn-soft" x-on:click="$refs.dialogoCompartilhar.close()">Fechar</button>
                </div>
            </div>
        </dialog>

        {{-- Links compartilhados neste navegador --}}
        <dialog x-ref="dialogoLinks" class="ps-dialog max-w-lg" x-on:click="if ($event.target === $el) $el.close()">
            <div class="p-6">
                <h2 class="font-display text-xl font-semibold">Links compartilhados</h2>
                <p class="mt-1 text-sm text-ps-muted">Links criados neste navegador. Revogue quando não quiser mais que ninguém acesse.</p>

                <p class="mt-5 rounded-xl bg-ps-sunken px-4 py-6 text-center text-sm text-ps-muted" x-show="links.length === 0">Você ainda não criou nenhum link por aqui.</p>

                <ul class="mt-4 max-h-80 space-y-2 overflow-y-auto" x-show="links.length > 0" x-cloak>
                    <template x-for="l in links" :key="l.id">
                        <li class="rounded-xl border border-ps-line p-3">
                            <p class="flex items-center gap-2 text-sm font-medium">
                                <span class="ps-badge" x-text="l.tipo === 'grupo' ? 'Grupo' : 'Favorito'"></span>
                                <span class="truncate" x-text="l.rotulo"></span>
                            </p>
                            <p class="mt-1 truncate text-xs text-ps-faint" x-text="l.url"></p>
                            <div class="mt-2 flex items-center gap-1">
                                <button type="button" class="ps-btn ps-btn-soft ps-btn-sm" x-on:click="copiar(l.url)"><flux:icon.clipboard class="size-3.5" /> Copiar</button>
                                <button type="button" class="ps-btn ps-btn-danger ps-btn-sm" x-on:click="revogar(l.id)"><flux:icon.no-symbol class="size-3.5" /> Revogar</button>
                            </div>
                        </li>
                    </template>
                </ul>

                <div class="mt-6 flex justify-end">
                    <button type="button" class="ps-btn ps-btn-soft" x-on:click="$refs.dialogoLinks.close()">Fechar</button>
                </div>
            </div>
        </dialog>

        {{-- Confirmação genérica --}}
        <dialog x-ref="dialogoConfirmar" class="ps-dialog" x-on:click="if ($event.target === $el) $el.close()">
            <div class="p-6">
                <h2 class="font-display text-xl font-semibold" x-text="confirmacao.titulo"></h2>
                <p class="mt-2 text-ps-muted" x-text="confirmacao.texto"></p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="ps-btn ps-btn-ghost" x-on:click="$refs.dialogoConfirmar.close()">Cancelar</button>
                    <button type="button" class="ps-btn bg-rose-600 text-white hover:bg-rose-700" x-bind:disabled="confirmacao.ocupado" x-on:click="confirmar()" x-text="confirmacao.rotulo"></button>
                </div>
            </div>
        </dialog>
    </div>
</x-layouts::app>
