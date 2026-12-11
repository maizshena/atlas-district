{{-- resources/views/components/events/update-notice.blade.php pengumuman event publik --}}
@props(['notice'])

<aside class="border-t border-border-token bg-surface-1 px-5 py-4 sm:px-7" aria-label="Pengumuman event">
    <p class="text-caption text-white">{{ $notice->message }}</p>
    <p class="mt-1 text-micro text-gray">Diperbarui {{ \App\Support\Formatters::jakartaDateTime($notice->created_at) }}</p>
</aside>
