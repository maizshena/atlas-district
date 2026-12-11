@props(['notice'])

<div {{ $attributes->class('relative border-t border-border-token bg-surface-1/90 px-5 py-3 text-caption text-white sm:px-7') }} role="status">
    <p class="whitespace-pre-line">{{ $notice->message }}</p>
    <p class="mt-1 text-micro text-gray">{{ \App\Support\Formatters::jakartaDateTime($notice->created_at) }}</p>
</div>