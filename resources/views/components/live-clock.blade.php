@props(['variant' => 'header', 'class' => ''])

<div
    {{ $attributes->merge(['class' => "live-clock $class"]) }}
    data-live-clock
    data-server-ts="{{ now()->valueOf() }}"
    role="timer"
    aria-live="off"
>
    <span class="live-clock-dot print:hidden" aria-hidden="true"></span>
    <span class="live-clock-desktop print:hidden hidden items-baseline gap-1.5 md:inline-flex">
        <span data-live-date></span>
        <span aria-hidden="true">•</span>
        <span data-live-time class="tabular-nums whitespace-nowrap shrink-0"></span>
    </span>
    <span class="live-clock-mobile print:hidden inline-flex md:hidden" data-live-time-mobile></span>
</div>
