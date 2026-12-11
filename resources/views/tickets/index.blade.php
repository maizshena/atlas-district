@extends('layouts.guest', ['title' => 'Tiket saya'])

@section('content')
    <x-bento.page-header eyebrow="Akses masuk konser" title="Tiket saya" description="Tunjukkan QR berikut di pintu masuk. Setiap tiket hanya dapat dipindai satu kali." />

    @if ($pendingOrders->isNotEmpty())
        <x-bento.tile span="6x2" tone="orange" class="mb-6">
            <h2 class="text-heading font-semibold">Menunggu pembayaran</h2>
            <ul class="mt-3 divide-y divide-border-token">
                @foreach ($pendingOrders as $order)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-caption">
                        <a href="{{ route('orders.show', $order) }}" class="truncate font-medium underline underline-offset-4">{{ $order->order_number }} &middot; {{ $order->items->map(fn ($item) => $item->ticketCategory->event->title)->unique()->join(', ') }}</a>
                        <span class="inline-flex items-center gap-1.5 text-micro font-semibold"><x-icon name="clock" :size="14" /> Berakhir {{ \App\Support\Formatters::jakartaDateTime($order->expires_at) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-bento.tile>
    @endif

    @if ($orders->isEmpty())
        <x-empty-state icon="ticket" title="Belum ada tiket" description="Tiket muncul di sini setelah pembayaran berhasil.">
            <x-button :href="route('events.index')" class="mt-5">Lihat konser</x-button>
        </x-empty-state>
    @else
        @foreach ($orders as $order)
            @php($event = $order->tickets->first()->orderItem->ticketCategory->event)
            <section class="mb-6" aria-labelledby="grup-{{ $order->id }}">
                <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="text-micro text-gray">{{ $order->order_number }}</p>
                        <h2 id="grup-{{ $order->id }}" class="text-title text-white">{{ $event->title }}</h2>
                    </div>
                    <p class="text-caption text-gray">{{ \App\Support\Formatters::jakartaDate($event->start_date) }} &middot; {{ $event->venue->name ?? '' }}</p>
                </div>

                <x-bento.grid as="ul">
                    @foreach ($order->tickets as $ticket)
                        <x-ticket.card :ticket="$ticket" />
                    @endforeach
                </x-bento.grid>
            </section>
        @endforeach

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection
