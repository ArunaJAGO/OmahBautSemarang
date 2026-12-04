@props(['class' => 'h-14 w-auto', 'variant' => 'default'])

@php
    $imageSrc = match($variant) {
        'badge' => '/images/omah-baut-badge.png',
        'original' => '/images/logo.jpg',
        default => '/images/omah-baut-logo.png',
    };
@endphp

<img src="{{ $imageSrc }}" 
     alt="Logo OMAH BAUT SEMARANG" 
     class="{{ $class }} object-contain drop-shadow-sm select-none"
     loading="eager"
     onerror="this.onerror=null; this.src='/images/logo.jpg';" />
