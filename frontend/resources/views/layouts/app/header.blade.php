@props([
    'title' => null,
    'flush' => false,
])

@php
    $usuario = auth()->user();

    $navegacao = $usuario
        ? [
            ['rota' => 'dashboard', 'nome' => 'Painel', 'icone' => 'home', 'ativa' => request()->routeIs('dashboard')],
            ['rota' => 'favoritos', 'nome' => 'Favoritos', 'icone' => 'star', 'ativa' => request()->routeIs('favoritos')],
            ['rota' => 'historico.pagina', 'nome' => 'Histórico', 'icone' => 'clock', 'ativa' => request()->routeIs('historico.pagina')],
        ]
        : [];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
        {{ $head ?? '' }}
    </head>
    <body class="flex min-h-screen flex-col bg-ps-bg font-sans text-ps-ink antialiased">
        <a href="#conteudo" class="sr-only z-50 rounded-lg bg-ps-surface px-4 py-2 text-sm focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Ir para o conteúdo
        </a>

        <header
            x-data="{ menu: false }"
            class="sticky top-0 z-40 border-b border-ps-line bg-ps-bg/85 backdrop-blur-md"
        >
            <div class="mx-auto flex h-16 w-full max-w-6xl items-center gap-3 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="group flex items-center gap-2.5" aria-label="{{ config('app.name') }} — início">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-brand-700 text-white shadow-sm transition group-hover:bg-brand-800 dark:bg-brand-400 dark:text-brand-950">
                        <x-app-logo-icon class="size-5 fill-current" />
                    </span>
                    <span class="font-display text-[1.15rem] font-semibold tracking-tight">{{ config('app.name') }}</span>
                </a>

                <nav class="ms-6 hidden items-center gap-1 md:flex" aria-label="Principal">
                    <a
                        href="{{ route('home') }}"
                        @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-ps-sunken',
                            'text-brand-700 dark:text-brand-300' => request()->routeIs('home', 'resultados'),
                            'text-ps-muted hover:text-ps-ink' => ! request()->routeIs('home', 'resultados'),
                        ])
                        @if (request()->routeIs('home', 'resultados')) aria-current="page" @endif
                    >Pesquisar</a>

                    @foreach ($navegacao as $item)
                        <a
                            href="{{ route($item['rota']) }}"
                            wire:navigate
                            @class([
                                'rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-ps-sunken',
                                'text-brand-700 dark:text-brand-300' => $item['ativa'],
                                'text-ps-muted hover:text-ps-ink' => ! $item['ativa'],
                            ])
                            @if ($item['ativa']) aria-current="page" @endif
                        >{{ $item['nome'] }}</a>
                    @endforeach
                </nav>

                <div class="ms-auto flex items-center gap-2">
                    @if ($usuario)
                        <flux:dropdown position="bottom" align="end">
                            <button
                                type="button"
                                class="flex cursor-pointer items-center gap-2 rounded-xl p-1 pe-2 transition hover:bg-ps-sunken focus-visible:outline-2 focus-visible:outline-brand-500"
                                data-test="user-menu-button"
                                aria-label="Menu da conta"
                            >
                                <span class="flex size-8 items-center justify-center rounded-lg bg-brand-100 text-xs font-semibold text-brand-800 dark:bg-brand-900 dark:text-brand-200">
                                    {{ $usuario->initials() }}
                                </span>
                                <span class="hidden max-w-32 truncate text-sm font-medium sm:block">{{ Str::before($usuario->nm_usuario, ' ') }}</span>
                                <flux:icon.chevron-down class="size-4 text-ps-faint" />
                            </button>

                            <flux:menu>
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <flux:avatar :name="$usuario->nm_usuario" :initials="$usuario->initials()" />
                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <flux:heading class="truncate">{{ $usuario->nm_usuario }}</flux:heading>
                                        <flux:text class="truncate">{{ $usuario->ds_email }}</flux:text>
                                    </div>
                                </div>

                                <flux:menu.separator />

                                <flux:menu.item :href="route('dashboard')" icon="home" wire:navigate>Painel</flux:menu.item>
                                <flux:menu.item :href="route('favoritos')" icon="star" wire:navigate>Favoritos</flux:menu.item>
                                <flux:menu.item :href="route('historico.pagina')" icon="clock" wire:navigate>Histórico</flux:menu.item>

                                <flux:menu.separator />

                                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>

                                <form method="POST" action="{{ route('logout') }}" class="w-full">
                                    @csrf
                                    <flux:menu.item
                                        as="button"
                                        type="submit"
                                        icon="arrow-right-start-on-rectangle"
                                        class="w-full cursor-pointer"
                                        data-test="logout-button"
                                    >
                                        {{ __('Log out') }}
                                    </flux:menu.item>
                                </form>
                            </flux:menu>
                        </flux:dropdown>
                    @else
                        <a href="{{ route('login') }}" class="ps-btn ps-btn-ghost hidden sm:inline-flex">{{ __('Log in') }}</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="ps-btn ps-btn-primary">Criar conta</a>
                        @endif
                    @endif

                    <button
                        type="button"
                        class="ps-icon-btn md:hidden"
                        x-on:click="menu = ! menu"
                        x-bind:aria-expanded="menu"
                        aria-controls="menu-movel"
                        aria-label="Abrir menu"
                    >
                        <flux:icon.bars-2 class="size-5" x-show="! menu" />
                        <flux:icon.x-mark class="size-5" x-show="menu" x-cloak />
                    </button>
                </div>
            </div>

            <nav
                id="menu-movel"
                x-show="menu"
                x-cloak
                x-transition.opacity
                class="border-t border-ps-line bg-ps-bg px-4 py-3 md:hidden"
                aria-label="Principal (celular)"
            >
                <div class="mx-auto flex max-w-6xl flex-col gap-1">
                    <a href="{{ route('home') }}" class="ps-menu-item"><flux:icon.magnifying-glass class="size-4" /> Pesquisar</a>
                    @foreach ($navegacao as $item)
                        <a href="{{ route($item['rota']) }}" class="ps-menu-item {{ $item['ativa'] ? 'font-semibold text-brand-700 dark:text-brand-300' : '' }}">
                            <x-dynamic-component :component="'flux::icon.'.$item['icone']" class="size-4" />
                            {{ $item['nome'] }}
                        </a>
                    @endforeach
                    @guest
                        <a href="{{ route('login') }}" class="ps-menu-item"><flux:icon.arrow-right class="size-4" /> {{ __('Log in') }}</a>
                    @endguest
                </div>
            </nav>
        </header>

        <main id="conteudo" class="flex-1">
            @if ($flush)
                {{ $slot }}
            @else
                <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
                    {{ $slot }}
                </div>
            @endif
        </main>

        <footer class="border-t border-ps-line">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-ps-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>© {{ now()->year }} {{ config('app.name') }}. Os resultados apontam para os sites de origem; nenhum conteúdo é hospedado aqui.</p>
                <p class="flex items-center gap-1.5">
                    <flux:icon.shield-check class="size-4 text-brand-600 dark:text-brand-300" />
                    Busca em fontes acadêmicas abertas
                </p>
            </div>
        </footer>

        {{-- Avisos rápidos (sucesso/erro) usados pelas telas --}}
        <div x-data class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4" aria-live="polite" role="status">
            <template x-for="aviso in $store.toast.items" :key="aviso.id">
                <div
                    x-transition
                    class="pointer-events-auto flex max-w-md items-start gap-2.5 rounded-xl border px-4 py-3 text-sm shadow-lg"
                    :class="aviso.tipo === 'erro'
                        ? 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-500/30 dark:bg-rose-950 dark:text-rose-100'
                        : 'border-ps-line bg-ps-surface text-ps-ink'"
                >
                    <span x-show="aviso.tipo !== 'erro'" class="mt-0.5 text-brand-600 dark:text-brand-300"><flux:icon.check class="size-4" /></span>
                    <span x-show="aviso.tipo === 'erro'" class="mt-0.5"><flux:icon.exclamation-triangle class="size-4" /></span>
                    <span x-text="aviso.texto"></span>
                </div>
            </template>
        </div>

        @fluxScripts
    </body>
</html>
