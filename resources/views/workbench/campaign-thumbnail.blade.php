<svg xmlns="http://www.w3.org/2000/svg" width="320" height="180" viewBox="0 0 320 180" role="img" aria-label="Campaign email preview">
    <rect width="320" height="180" fill="#edf1f5"/>
    <rect x="11" y="9" width="298" height="163" rx="8" fill="#ffffff" stroke="#d8e0e8"/>
    <path d="M11 17a8 8 0 0 1 8-8h282a8 8 0 0 1 8 8v17H11Z" fill="#f8fafc"/>
    <circle cx="25" cy="21" r="3" fill="#cbd5e1"/><circle cx="36" cy="21" r="3" fill="#cbd5e1"/><circle cx="47" cy="21" r="3" fill="#cbd5e1"/>
    <rect x="20" y="44" width="280" height="4" rx="2" fill="{{ $accent }}"/>
    @if($imageData)
        <image x="20" y="56" width="280" height="80" preserveAspectRatio="xMidYMid slice" href="{{ $imageData }}"/>
        @foreach($titleLines as $index => $line)
            <text x="22" y="{{ 151 + $index * 15 }}" fill="#263447" font-family="Arial, sans-serif" font-size="12" font-weight="700">{{ $line }}</text>
        @endforeach
    @else
        <rect x="20" y="57" width="280" height="24" rx="4" fill="{{ $accent }}" opacity=".1"/>
        @foreach($titleLines as $index => $line)
            <text x="27" y="{{ 73 + $index * 20 }}" fill="#263447" font-family="Arial, sans-serif" font-size="15" font-weight="700">{{ $line }}</text>
        @endforeach
        @foreach($excerptLines as $index => $line)
            <text x="23" y="{{ 125 + $index * 16 }}" fill="#64748b" font-family="Arial, sans-serif" font-size="11">{{ $line }}</text>
        @endforeach
        <rect x="23" y="153" width="54" height="7" rx="3.5" fill="{{ $accent }}" opacity=".75"/>
    @endif
</svg>
