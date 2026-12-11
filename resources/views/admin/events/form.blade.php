{{-- resources/views/admin/events/form.blade.php form event bersama dengan field terkunci untuk organizer --}}
@extends('layouts.admin', ['title' => $event->exists ? 'Ubah event' : 'Tambah event'])

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $infoOnly = ! $isAdmin && $event->exists;
        $selectedArtists = collect(old('artist_ids', $event->exists ? $event->artists->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
        $toLocal = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '';
    @endphp

    <x-admin.form-tile
        :back="route('admin.events.index')"
        back-label="Event"
        :title="$event->exists ? 'Ubah event' : 'Tambah event'"
        :description="$isAdmin ? 'Jadwal memakai zona waktu WIB.' : 'Event baru akan ditinjau admin sebelum tayang. Jadwal memakai zona waktu WIB.'"
        :action="$event->exists ? route('admin.events.update', $event) : route('admin.events.store')"
        multipart
        :method="$event->exists ? 'PUT' : null"
        :cancel="route('admin.events.index')"
        x-data="{ closed: @js((bool) old('is_closed', $event->is_closed)) }"
    >
        <x-input label="Nama event" name="title" :value="$event->title" required />

        @if ($infoOnly)
            <x-admin.locked-event-info :event="$event" />
        @else
            <x-input label="Slug" name="slug" :value="$event->slug" required />

                <div x-data="rentalEstimate(@js($venues->mapWithKeys(fn ($venue) => [$venue->id => (float) $venue->rental_price_per_day])), @js(old('venue_id', $event->venue_id)), @js($toLocal(old('start_date', $event->start_date))), @js($toLocal(old('end_date', $event->end_date))))">
                <x-select name="venue_id" label="Venue" required x-model="venueId">
                    <option value="">Pilih venue</option>
                    @foreach ($venues as $venue)
                        <option value="{{ $venue->id }}">{{ $venue->name }} · {{ $venue->location }} · {{ \App\Support\Formatters::rupiah($venue->rental_price_per_day) }}/hari</option>
                    @endforeach
                </x-select>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input label="Mulai (WIB)" name="start_date" type="datetime-local" :value="$toLocal(old('start_date', $event->start_date))" x-model="start" required />
                    <x-input label="Selesai (WIB)" name="end_date" type="datetime-local" :value="$toLocal(old('end_date', $event->end_date))" x-model="end" required />
                </div>
                <p class="text-caption text-gray">Estimasi sewa: <span class="num text-white" x-text="formattedFee()">Rp 0</span></p>
            </div>
        @endif

        <x-textarea label="Deskripsi" name="description" rows="5" required>{{ $event->description }}</x-textarea>

        <x-admin.file-field label="Banner event" name="banner" :preview="$event->banner_url" preview-alt="Banner event" hint="Rasio 16:9, JPG/PNG/WEBP maks 5 MB." />

        @unless ($infoOnly)
            <fieldset>
                <legend class="mb-2 text-caption font-medium text-gray">Artis yang tampil</legend>
                @if ($artists->isEmpty())
                    <p class="text-caption text-gray">Belum ada artis. Hubungi admin untuk menambahkannya.</p>
                @else
                    <div class="grid max-h-56 gap-1 overflow-y-auto rounded-input border border-border-token bg-surface-1 p-2 sm:grid-cols-2">
                        @foreach ($artists as $option)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-btn px-2 text-caption text-white transition hover:bg-surface-2">
                                <input type="checkbox" name="artist_ids[]" value="{{ $option->id }}" @checked(in_array($option->id, $selectedArtists, true)) class="h-4 w-4 rounded border-border-strong bg-surface-3 accent-white">
                                {{ $option->name }}
                            </label>
                        @endforeach
                    </div>
                @endif
                @error('artist_ids')<span class="mt-1 block text-micro text-pink">{{ $message }}</span>@enderror
            </fieldset>
        @endunless

        @if ($isAdmin)
            <input type="hidden" name="is_closed" :value="closed ? 1 : 0">
            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-input border border-border-token bg-surface-1 p-4">
                <input type="checkbox" x-model="closed" class="h-4 w-4 rounded border-border-strong bg-surface-3 accent-white">
                <span>
                    <span class="block text-caption font-medium text-white">Tutup penjualan</span>
                    <span class="block text-micro text-gray">Pengunjung tidak dapat membuat pesanan baru untuk event ini.</span>
                </span>
            </label>
        @endif
    </x-admin.form-tile>
@endsection