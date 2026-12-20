@props(['sign'])

@php
    $gloss = (string) ($sign->gloss ?? $sign->code);
    $label = str_pad(mb_substr($gloss, 0, 5), 5, ' ', STR_PAD_BOTH);
@endphp

<figure {{ $attributes->merge(['class' => 'font-mono text-xs text-muted']) }}>
    <pre aria-hidden="true" class="overflow-x-auto leading-snug text-accent">{{ '   ┌─┐ ┌─┐ ┌─┐ ┌─┐
   │ │ │ │ │ │ │ │
   └┬┘ └┬┘ └┬┘ └┬┘
 ┌──┴───┴───┴───┴──┐
 │  ●───●───●───●  │
 └────────┬────────┘
          │ ['.$label.']
          ▼' }}</pre>
    <figcaption class="mt-1">{{ $sign->name }} · {{ $sign->gloss ?? $sign->code }}</figcaption>
</figure>
