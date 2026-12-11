@extends('layouts.guest', ['title' => $title])

@section('content')
    <section class="mx-auto flex max-w-md flex-col items-center py-16 text-center">
        <x-bento.icon-badge icon="alert" size="lg" />
        <p class="num mt-4 text-micro text-gray">{{ $code }}</p>
        <h1 class="mt-1 text-title text-white">{{ $title }}</h1>
        <p class="mt-2 text-caption text-gray">{{ $message }}</p>
        <x-back-link :href="route('events.index')" class="mt-6">Kembali ke beranda</x-back-link>
    </section>
@endsection