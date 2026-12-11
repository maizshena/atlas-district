@extends('layouts.admin', ['title' => $venue->exists ? 'Ubah venue' : 'Tambah venue'])

@section('content')
    <x-admin.form-tile
        :back="route('admin.venues.index')"
        back-label="Venue"
        :title="$venue->exists ? 'Ubah venue' : 'Tambah venue'"
        description="Data venue dipakai saat membuat event konser."
        :action="$venue->exists ? route('admin.venues.update', $venue) : route('admin.venues.store')"
        multipart
        :method="$venue->exists ? 'PUT' : null"
        :cancel="route('admin.venues.index')"
    >
        <x-input label="Nama venue" name="name" :value="$venue->name" required />
        <x-textarea label="Lokasi" name="location" rows="3" required>{{ $venue->location }}</x-textarea>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input label="Kapasitas" name="capacity" type="number" min="1" :value="$venue->capacity" required />
            <x-input label="Harga sewa per hari (Rp)" name="rental_price_per_day" type="number" min="0" step="1000" :value="$venue->rental_price_per_day" required />
        </div>
        <x-admin.file-field label="Gambar venue" name="image" :preview="$venue->image_url" preview-alt="Gambar venue" />

    </x-admin.form-tile>
@endsection
