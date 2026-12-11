@props(['code', 'title', 'description', 'icon' => 'alert', 'tone' => 'pink'])

@extends('layouts.guest', ['title' => $code.' · '.$title])

@section('content')
    <div class="mx-auto w-full max-w-xl py-10">
        <x-bento.tile span="2x2" :tone="$tone" as="section" :aria-label="'Kesalahan '.$code">
            <div class="flex h-full flex-col justify-center">
                <x-bento.icon-badge :icon="$icon" />
                <p class="num mt-4 text-display">{{ $code }}</p>
                <h1 class="mt-1 text-title">{{ $title }}</h1>
                <p class="mt-2 text-caption">{{ $description }}</p>
                <x-button :href="route('events.index')" class="mt-6 w-fit">Kembali ke beranda</x-button>
            </div>
        </x-bento.tile>
    </div>
@endsection
