@props([
    'title' => null,
    'flush' => false,
])

<x-layouts::app.header :title="$title" :flush="$flush">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    {{ $slot }}
</x-layouts::app.header>
