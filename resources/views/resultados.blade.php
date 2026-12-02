@php
    $q = trim((string) request('q', ''));
    $pagina = max(1, (int) request('page', 1));
@endphp

<x-layouts::app :title="$q !== '' ? 'Resultados para “'.$q.'”' : 'Pesquisar'">
    <div
        x-data="resultados({
            q: @js($q),
            pagina: {{ $pagina }},
            logado: @js(auth()->check()),
            minimo: {{ (int) config('busca.minimo_resultados') }},
            urls: {
                busca: @js(route('busca.index', absolute: false)),
                login: @js(route('login', absolute: false)),
                favorito: @js(route('bookmarks.favoritar', ['pagina' => '__ID__'], false)),
            },
        })"
        class="mx-auto w-full max-w-4xl"
    >
        <div x-ref="topo" class="scroll-mt-24">
            <x-busca-form :valor="$q" />
        </div>

        {{-- Nenhuma busca feita ainda --}}
        <div x-show="estado === 'vazio'" x-cloak class="ps-card mt-8 flex flex-col items-center px-6 py-14 text-center">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-100 text-brand-700 dark:bg-brand-900 dark:text-brand-200">
                <flux:icon.magnifying-glass class="size-7" />
            </span>
            <h1 class="mt-5 font-display text-2xl font-semibold">O que você quer descobrir hoje?</h1>
            <p class="mt-2 max-w-md text-ps-muted">Digite um assunto acima. Quanto mais específico o termo, melhores os resultados.</p>
        </div>

        {{-- Carregando --}}
        <div x-show="estado === 'carregando'" class="mt-8 space-y-4" aria-busy="true" aria-live="polite">
            <p class="sr-only">Buscando resultados…</p>
            @foreach (range(1, 4) as $i)
                <div class="ps-card space-y-3 p-5" aria-hidden="true">
                    <div class="ps-skeleton h-3 w-32"></div>
                    <div class="ps-skeleton h-6 w-4/5"></div>
                    <div class="ps-skeleton h-4 w-full"></div>
                    <div class="ps-skeleton h-4 w-2/3"></div>
                </div>
            @endforeach
        </div>

        {{-- Erro: busca recusada, limite diário ou falha --}}
        <div x-show="estado === 'erro'" x-cloak class="mt-8">
            <template x-if="erro">
                <div class="ps-card flex flex-col items-center px-6 py-12 text-center" role="alert">
                    <span
                        class="flex size-14 items-center justify-center rounded-2xl"
                        :class="erro.tipo === 'falha'
                            ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                            : 'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-300'"
                    >
                        <flux:icon.no-symbol class="size-7" x-show="erro.tipo === 'recusada'" />
                        <flux:icon.clock class="size-7" x-show="erro.tipo === 'limite'" x-cloak />
                        <flux:icon.exclamation-triangle class="size-7" x-show="erro.tipo === 'falha'" x-cloak />
                    </span>

                    <h1 class="mt-5 font-display text-2xl font-semibold" x-text="erro.titulo"></h1>
                    <p class="mt-2 max-w-md text-ps-muted" x-text="erro.texto"></p>

                    <p x-show="erro.tipo === 'recusada'" class="mt-3 max-w-md text-sm text-ps-faint">
                        O Pesquisa Segura bloqueia termos ligados a conteúdo impróprio ou perigoso. Tente reformular a busca.
                    </p>

                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <button type="button" class="ps-btn ps-btn-primary" x-show="erro.tipo === 'falha'" x-on:click="carregar(pag.atual)">
                            <flux:icon.arrow-path class="size-4" /> Tentar de novo
                        </button>

                        <template x-if="erro.tipo === 'limite' && ! logado">
                            <div class="flex flex-wrap justify-center gap-3">
                                <a href="{{ route('register') }}" class="ps-btn ps-btn-primary">Criar conta e ter {{ config('busca.limite_autenticado') }} buscas por dia</a>
                                <a href="{{ route('login') }}" class="ps-btn ps-btn-outline">{{ __('Log in') }}</a>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Resultados --}}
        <div x-show="estado === 'ok'" x-cloak class="mt-8">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h1 class="font-display text-2xl font-semibold tracking-tight">
                    <span x-text="plural(pag.total, 'resultado', 'resultados')"></span>
                    <span class="font-normal text-ps-muted">para</span>
                    “<span x-text="q"></span>”
                </h1>
                <p class="text-sm text-ps-faint" x-show="pag.total > 0">Ordenados por relevância e credibilidade da fonte</p>
            </div>

            {{-- Sem resultados --}}
            <div x-show="itens.length === 0" class="ps-card mt-6 flex flex-col items-center px-6 py-14 text-center">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-ps-sunken text-ps-muted">
                    <flux:icon.inbox class="size-7" />
                </span>
                <h2 class="mt-5 font-display text-xl font-semibold">Nada encontrado por enquanto</h2>
                <p class="mt-2 max-w-md text-ps-muted">Confira a ortografia ou tente termos mais gerais. Também pode escrever o assunto em inglês, já que muitas publicações estão nesse idioma.</p>
            </div>

            <ol class="mt-6 space-y-4" x-show="itens.length > 0">
                <template x-for="(r, indice) in itens" :key="r.id">
                    <li>
                        <article class="ps-card ps-rise p-5 transition hover:border-brand-500/60 sm:p-6" :style="`--i: ${indice}`">
                            <p class="flex items-center gap-1.5 text-xs text-ps-faint">
                                <flux:icon.globe-alt class="size-3.5" />
                                <span class="truncate" x-text="host(r.url)"></span>
                            </p>

                            <h2 class="mt-1.5 font-display text-xl leading-snug font-semibold text-pretty sm:text-[1.35rem]">
                                <a
                                    class="text-brand-800 decoration-brand-700/30 underline-offset-4 hover:underline dark:text-brand-200"
                                    :href="seguro(r.url)"
                                    target="_blank"
                                    rel="noopener noreferrer nofollow"
                                    x-text="r.titulo"
                                ></a>
                            </h2>

                            <p class="mt-2 line-clamp-3 text-[0.95rem] leading-relaxed text-ps-muted" x-show="r.resumo" x-text="r.resumo"></p>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ps-line pt-3">
                                <span
                                    class="inline-flex items-center gap-2 text-xs text-ps-muted"
                                    :title="`Credibilidade ${rotuloCredibilidade(r.fonte.credibilidade).toLowerCase()} (${r.fonte.credibilidade}/10)`"
                                >
                                    <span class="font-medium text-ps-ink" x-text="r.fonte.nome"></span>
                                    <span class="ps-meter" role="img" :aria-label="`Credibilidade ${r.fonte.credibilidade} de 10`">
                                        <span :class="corCredibilidade(r.fonte.credibilidade)" :style="`width: ${r.fonte.credibilidade * 10}%`"></span>
                                    </span>
                                    <span x-text="`${r.fonte.credibilidade}/10`"></span>
                                </span>

                                <div class="flex items-center gap-1.5">
                                    <a
                                        class="ps-btn ps-btn-ghost ps-btn-sm"
                                        :href="seguro(r.url)"
                                        target="_blank"
                                        rel="noopener noreferrer nofollow"
                                    >
                                        Abrir fonte <flux:icon.arrow-top-right-on-square class="size-3.5" />
                                    </a>

                                    <button
                                        type="button"
                                        class="ps-btn ps-btn-sm"
                                        :class="salvos[r.id]
                                            ? 'bg-amber-100 text-amber-900 hover:bg-amber-200 dark:bg-amber-400/15 dark:text-amber-200 dark:hover:bg-amber-400/25'
                                            : 'ps-btn-soft'"
                                        :disabled="!! ocupados[r.id]"
                                        :aria-pressed="salvos[r.id] ? 'true' : 'false'"
                                        :title="logado ? (salvos[r.id] ? 'Remover dos favoritos' : 'Salvar nos favoritos') : 'Entre para salvar nos favoritos'"
                                        x-on:click="salvos[r.id] ? desfazer(r) : salvar(r)"
                                    >
                                        <flux:icon.star class="size-4" x-show="! salvos[r.id]" />
                                        <flux:icon.star variant="solid" class="size-4 text-amber-500" x-show="salvos[r.id]" x-cloak />
                                        <span x-text="salvos[r.id] ? 'Salvo' : 'Salvar'"></span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </li>
                </template>
            </ol>

            <div x-show="poucosResultados && itens.length > 0" x-cloak class="mt-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/25 dark:bg-amber-400/10 dark:text-amber-200">
                <flux:icon.information-circle class="mt-0.5 size-4 shrink-0" />
                <p>Encontramos poucos resultados. Já pedimos uma nova coleta nas fontes para este assunto; tente de novo daqui a pouco.</p>
            </div>

            <div x-show="poucosResultados && itens.length === 0" x-cloak class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/25 dark:bg-amber-400/10 dark:text-amber-200">
                <flux:icon.information-circle class="mt-0.5 size-4 shrink-0" />
                <p>Já pedimos uma nova coleta nas fontes para este assunto. Volte em alguns minutos: os resultados podem aparecer.</p>
            </div>

            <div class="mt-6">
                <x-paginacao />
            </div>
        </div>
    </div>
</x-layouts::app>
