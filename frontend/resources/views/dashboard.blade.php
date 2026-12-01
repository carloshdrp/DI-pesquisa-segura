@php
    $usuario = auth()->user();
    $limite = (int) $usuario->nr_limite_busca_dia;
    // O contador só zera na próxima busca do dia; se a data é antiga, hoje ainda não houve nenhuma.
    $contadorVencido = $usuario->dt_referencia_contador && $usuario->dt_referencia_contador->lt(today());
    $usadas = min($contadorVencido ? 0 : (int) $usuario->nr_buscas_hoje, $limite);
    $restantes = max(0, $limite - $usadas);
    $percentual = $limite > 0 ? (int) round($usadas / $limite * 100) : 0;
    $corBarra = $percentual >= 100 ? 'bg-rose-500' : ($percentual >= 80 ? 'bg-amber-500' : 'bg-brand-600 dark:bg-brand-400');
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto w-full max-w-6xl">
        <header class="ps-rise" style="--i: 0">
            <p class="ps-eyebrow">Painel</p>
            <h1 class="mt-2 font-display text-4xl font-medium tracking-tight">Olá, {{ Str::before($usuario->nm_usuario, ' ') }}.</h1>
            <p class="mt-2 text-ps-muted">Pesquise, retome buscas anteriores e acesse o que você guardou.</p>
        </header>

        <div
            x-data="recentes({
                urls: {
                    historico: @js(route('historico.index', absolute: false)),
                    favoritos: @js(route('bookmarks.index', absolute: false)),
                    login: @js(route('login', absolute: false)),
                },
            })"
            class="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem]"
        >
            <div class="space-y-6">
                {{-- Nova busca --}}
                <section class="ps-card ps-rise p-5 sm:p-6" style="--i: 1">
                    <h2 class="font-display text-xl font-semibold">Nova busca</h2>
                    <x-busca-form class="mt-4" />
                </section>

                {{-- Buscas recentes --}}
                <section class="ps-card ps-rise p-5 sm:p-6" style="--i: 2" aria-labelledby="titulo-recentes">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="titulo-recentes" class="font-display text-xl font-semibold">Buscas recentes</h2>
                        <a href="{{ route('historico.pagina') }}" class="ps-link text-sm" wire:navigate>Ver histórico</a>
                    </div>

                    <div class="mt-4 space-y-3" x-show="buscas.carregando" aria-hidden="true">
                        <div class="ps-skeleton h-10 w-full"></div>
                        <div class="ps-skeleton h-10 w-full"></div>
                        <div class="ps-skeleton h-10 w-full"></div>
                    </div>

                    <p class="mt-4 text-sm text-ps-muted" x-show="buscas.falhou" x-cloak>Não foi possível carregar o histórico agora.</p>

                    <p class="mt-4 text-sm text-ps-muted" x-show="! buscas.carregando && ! buscas.falhou && buscas.itens.length === 0" x-cloak>
                        Você ainda não fez nenhuma busca. Experimente pesquisar um assunto acima.
                    </p>

                    <ul class="mt-3 divide-y divide-ps-line" x-show="buscas.itens.length > 0" x-cloak>
                        <template x-for="busca in buscas.itens" :key="busca.id_busca">
                            <li>
                                <a
                                    class="group -mx-2 flex items-center gap-3 rounded-lg px-2 py-3 transition hover:bg-ps-sunken"
                                    :href="urlBusca(@js(route('resultados', absolute: false)), busca.ds_termo)"
                                >
                                    <flux:icon.clock class="size-4 shrink-0 text-ps-faint" />
                                    <span class="min-w-0 flex-1 truncate font-medium" x-text="busca.ds_termo"></span>
                                    <span class="hidden text-xs text-ps-faint sm:block" x-text="`${rotuloDia(busca.dt_busca)}, ${hora(busca.dt_busca)}`"></span>
                                    <span class="ps-badge" x-text="plural(busca.nr_resultados, 'resultado', 'resultados')"></span>
                                </a>
                            </li>
                        </template>
                    </ul>
                </section>

                {{-- Favoritos recentes --}}
                <section class="ps-card ps-rise p-5 sm:p-6" style="--i: 3" aria-labelledby="titulo-favoritos">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="titulo-favoritos" class="font-display text-xl font-semibold">Favoritos recentes</h2>
                        <a href="{{ route('favoritos') }}" class="ps-link text-sm" wire:navigate>Ver todos</a>
                    </div>

                    <div class="mt-4 space-y-3" x-show="favoritos.carregando" aria-hidden="true">
                        <div class="ps-skeleton h-12 w-full"></div>
                        <div class="ps-skeleton h-12 w-full"></div>
                    </div>

                    <p class="mt-4 text-sm text-ps-muted" x-show="favoritos.falhou" x-cloak>Não foi possível carregar os favoritos agora.</p>

                    <p class="mt-4 text-sm text-ps-muted" x-show="! favoritos.carregando && ! favoritos.falhou && favoritos.itens.length === 0" x-cloak>
                        Nada salvo ainda. Use o botão <strong class="font-semibold text-ps-ink">Salvar</strong> nos resultados para guardar o que for útil.
                    </p>

                    <ul class="mt-3 divide-y divide-ps-line" x-show="favoritos.itens.length > 0" x-cloak>
                        <template x-for="favorito in favoritos.itens" :key="favorito.id_bookmark">
                            <li class="py-3">
                                <a
                                    class="font-medium text-brand-800 decoration-brand-700/30 underline-offset-4 hover:underline dark:text-brand-200"
                                    :href="seguro(favorito.pagina_indexada.ds_url)"
                                    target="_blank"
                                    rel="noopener noreferrer nofollow"
                                    x-text="favorito.pagina_indexada.ds_titulo"
                                ></a>
                                <p class="mt-0.5 flex items-center gap-2 text-xs text-ps-faint">
                                    <span x-text="favorito.pagina_indexada.fonte?.nm_fonte"></span>
                                    <span aria-hidden="true">·</span>
                                    <span x-text="`salvo em ${dataCurta(favorito.dt_criacao)}`"></span>
                                </p>
                            </li>
                        </template>
                    </ul>
                </section>
            </div>

            <aside class="space-y-6">
                {{-- Uso do dia --}}
                <section class="ps-card ps-rise p-5 sm:p-6" style="--i: 2" aria-labelledby="titulo-uso">
                    <h2 id="titulo-uso" class="font-display text-xl font-semibold">Buscas de hoje</h2>

                    <p class="mt-4 flex items-baseline gap-1.5">
                        <span class="font-display text-5xl font-medium tracking-tight tabular-nums" data-test="buscas-restantes">{{ $restantes }}</span>
                        <span class="text-ps-muted">{{ $restantes === 1 ? 'busca restante' : 'buscas restantes' }}</span>
                    </p>

                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-ps-line" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $limite }}" aria-valuenow="{{ $usadas }}" aria-label="Buscas usadas hoje">
                        <div class="h-full rounded-full transition-all {{ $corBarra }}" style="width: {{ $percentual }}%"></div>
                    </div>

                    <p class="mt-2.5 text-sm text-ps-muted">{{ $usadas }} de {{ $limite }} usadas. O contador zera à meia-noite.</p>
                </section>

                {{-- Tópicos em alta --}}
                <section
                    x-data="topicos({ urls: { topicos: @js(route('topicos.index', absolute: false)) } })"
                    class="ps-card ps-rise p-5 sm:p-6"
                    style="--i: 3"
                    aria-labelledby="titulo-topicos"
                >
                    <h2 id="titulo-topicos" class="font-display text-xl font-semibold">Em alta</h2>

                    <div class="mt-4 flex flex-wrap gap-2" x-show="carregando" aria-hidden="true">
                        <span class="ps-skeleton h-8 w-24 rounded-full"></span>
                        <span class="ps-skeleton h-8 w-32 rounded-full"></span>
                        <span class="ps-skeleton h-8 w-20 rounded-full"></span>
                    </div>

                    <p class="mt-3 text-sm text-ps-muted" x-show="! carregando && itens.length === 0" x-cloak>
                        Os assuntos mais pesquisados aparecem aqui assim que houver buscas.
                    </p>

                    <ul class="mt-4 flex flex-wrap gap-2" x-show="itens.length > 0" x-cloak>
                        <template x-for="topico in itens" :key="topico.termo">
                            <li>
                                <a class="ps-chip py-1 text-[0.8rem]" :href="urlBusca(@js(route('resultados', absolute: false)), topico.termo)" x-text="topico.termo"></a>
                            </li>
                        </template>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::app>
