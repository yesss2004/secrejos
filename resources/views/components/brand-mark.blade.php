@props(['class' => 'h-10 w-10'])

<img
    src="{{ asset('logo-bpbd-kota.png') }}"
    alt="Logo BPBD Kota Yogyakarta"
    {{ $attributes->merge(['class' => 'shrink-0 rounded-full object-contain '.$class]) }}
>
