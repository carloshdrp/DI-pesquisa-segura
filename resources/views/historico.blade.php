<x-layouts::app title="Histórico">
    <div
        x-data="historico({
            urls: {
                lista: @js(route('historico.index', absolute: false)),
                remover: @js(route('historico.destroy', ['busca' => '__ID__'], false)),
                limpar: @js(route('historico.limpar', absolute: false)),
                login: @js(route('login', absolute: false)),
            },
        })"
        class="mx-auto w-full max-w-3xl"
    >
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="ps-eyebrow">Suas buscas</p>
                <h1 class="mt-2 font-display text-4xl font-medium tracking-tight">Histórico</h1>
                <p class="mt-2 text-ps-muted">Só você vê esta lista. Repita uma busca com um clique ou apague o que quiser.</p>
            </div>

            <button
                type="button"
                class="ps-btn ps-btn-outline ps-btn-sm ps-btn-danger"
                x-show="estado === 'ok' && pag.total > 0"
                x-cloak
                x-on:click="pedirLimpeza()"
            >
                <flux:icon.trash class="size-4" /> Limpar histórico
            </button>
        </header>

        {{-- Carregando --}}
        <div x-show="estado === 'carregando'" class="mt-8 space-y-3" aria-busy="true">
            <p class="sr-only">Carregando histórico…</p>
            @foreach (range(1, 5) as $i)
                <div class="ps-skeleton h-14 w-full rounded-xl" aria-hidden="true"></div>
            @endforeach
        </div>

        {{-- Erro --}}
        <div x-show="estado === 'erro'" x-cloak class="ps-card mt-8 flex flex-col items-center px-6 py-12 text-center" role="alert">
            <flux:icon.exclamation-triangle class="size-8 text-rose-600 dark:text-rose-300" />
            <h2 class="mt-4 font-display text-xl font-semibold">Não foi possível carregar o histórico</h2>
            <p class="mt-1 text-ps-muted" x-text="mensagemErro"></p>
            <button type="button" class="ps-btn ps-btn-primary mt-5" x-on:click="carregar(pag.atual)">
                <flux:icon.arrow-path class="size-4" /> Tentar de novo
            </button>
        </div>

        {{-- Vazio --}}
        <div x-show="estado === 'ok' && pag.total === 0" x-cloak class="ps-card mt-8 flex flex-col items-center px-6 py-14 text-center">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-ps-sunken text-ps-muted"><flux:icon.clock class="size-7" /></span>
            <h2 class="mt-5 font-display text-2xl font-semibold">Seu histórico está vazio</h2>
            <p class="mt-2 max-w-sm text-ps-muted">As buscas que você fizer logado aparecem aqui.</p>
            <a href="{{ route('home') }}" class="ps-btn ps-btn-primary mt-6">Fazer uma busca</a>
        </div>

        {{-- Lista agrupada por dia --}}
        <div x-show="estado === 'ok' && itens.length > 0" x-cloak class="mt-8 space-y-8">
            <p class="text-sm text-ps-faint" x-text="plural(pag.total, 'busca registrada', 'buscas registradas')"></p>

            <template x-for="dia in dias" :key="dia.rotulo">
                <section>
                    <h2 class="mb-2 text-xs font-semibold tracking-[0.14em] text-ps-faint uppercase" x-text="dia.rotulo"></h2>

                    <ul class="ps-card divide-y divide-ps-line overflow-hidden">
                        <template x-for="busca in dia.itens" :key="busca.id_busca">
                            <li class="group flex items-center gap-3 px-4 py-3 transition hover:bg-ps-sunken/70">
                                <flux:icon.magnifying-glass class="size-4 shrink-0 text-ps-faint" />

                                <a class="min-w-0 flex-1" :href="urlBusca(@js(route('resultados', absolute: false)), busca.ds_termo)" title="Repetir esta busca">
                                    <span class="block truncate font-medium" x-text="busca.ds_termo"></span>
                                    <span class="block text-xs text-ps-faint" x-text="`${hora(busca.dt_busca)} · ${plural(busca.nr_resultados, 'resultado', 'resultados')}`"></span>
                                </a>

                                <a
                                    class="ps-icon-btn"
                                    :href="urlBusca(@js(route('resultados', absolute: false)), busca.ds_termo)"
                                    aria-label="Repetir busca"
                                    title="Repetir busca"
                                >
                                    <flux:icon.arrow-path class="size-4" />
                                </a>

                                <button
                                    type="button"
                                    class="ps-icon-btn hover:text-rose-700 dark:hover:text-rose-300"
                                    x-bind:disabled="ocupado"
                                    x-on:click="remover(busca)"
                                    aria-label="Remover do histórico"
                                    title="Remover do histórico"
                                >
                                    <flux:icon.trash class="size-4" />
                                </button>
                            </li>
                        </template>
                    </ul>
                </section>
            </template>

            <x-paginacao />
        </div>

        {{-- Confirmação de limpeza --}}
        <dialog x-ref="dialogoLimpar" class="ps-dialog" x-on:click="if ($event.target === $el) $el.close()">
            <div class="p-6">
                <h2 class="font-display text-xl font-semibold">Limpar todo o histórico?</h2>
                <p class="mt-2 text-ps-muted">Todas as suas buscas serão apagadas. Esta ação não pode ser desfeita.</p>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="ps-btn ps-btn-ghost" x-on:click="$refs.dialogoLimpar.close()">Cancelar</button>
                    <button type="button" class="ps-btn bg-rose-600 text-white hover:bg-rose-700" x-bind:disabled="ocupado" x-on:click="limpar()">Limpar histórico</button>
                </div>
            </div>
        </dialog>
    </div>
</x-layouts::app>
