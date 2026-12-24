@php
    $paths = [
        'th-large' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'report' => 'M5 2h9l5 5v15H5z M14 2v6h5 M9 18v-3 M12 18v-7 M15 18v-5',
        'signal' => 'M2 12h5l3-8 4 16 3-8h5',
        'paper-plane' => 'M21 3 3 10l7 3 3 8 8-18z M10 13 21 3',
        'pen-nib' => 'm14 5 5 5 M4 20l5-1 12-12a2 2 0 0 0-5-5L4 15z',
        'clone' => 'M8 8h13v13H8z M16 8V3H3v13h5',
        'user-friends' => 'M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z M5 21v-2a7 7 0 0 1 14 0v2 M18 4a3 3 0 0 1 0 6 M20 13a5 5 0 0 1 3 5',
        'envelope' => 'M3 5h18v14H3z M3 6l9 7 9-7',
        'bell' => 'M18 9a6 6 0 0 0-12 0c0 5-2 6-2 8h16c0-2-2-3-2-8 M10 20a2.5 2.5 0 0 0 4 0',
        'inbox' => 'M3 13l3-9h12l3 9v7H3z M3 13h5l2 3h4l2-3h5',
        'project-diagram' => 'M9 3h6v5H9z M12 8v4 M5 16v-4h14v4 M2 16h6v5H2z M16 16h6v5h-6z',
        'reply' => 'M10 5 3 11l7 6v-4h3c4 0 7 2 8 5 0-7-3-10-10-10h-1z',
        'share-alt' => 'M8 12H3m5 0c5 0 3-7 8-7h4m-3-3 3 3-3 3 M8 12c5 0 3 7 8 7h4m-3-3 3 3-3 3',
        'address-book' => 'M5 3h15v18H5z M3 7h4m-4 5h4m-4 5h4 M15 9a2 2 0 1 1-4 0 2 2 0 0 1 4 0z M9 17a4 4 0 0 1 8 0',
        'server' => 'M3 4h18v6H3z M3 14h18v6H3z M6 7h1m-1 10h1',
        'user-cog' => 'M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M2 21v-2a7 7 0 0 1 10-6 M14 16h7m-2-2 2 2-2 2 M15 20h5',
    ];
@endphp
<svg class="wb-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $paths[$icon] }}"/>
</svg>
