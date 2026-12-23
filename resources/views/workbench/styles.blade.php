<script src="{{ asset('workbench/appearance.js').'?v='.filemtime(public_path('workbench/appearance.js')) }}"></script>
<script>try{document.documentElement.dataset.secondary=localStorage.getItem('sendportal:secondary')==='closed'?'closed':'open'}catch{document.documentElement.dataset.secondary='open'}</script>
<link rel="stylesheet" href="{{ asset('workbench/shell.css').'?v='.filemtime(public_path('workbench/shell.css')) }}">
@if(request()->routeIs('users.*'))
    <link rel="stylesheet" href="{{ asset('workbench/access.css').'?v='.filemtime(public_path('workbench/access.css')) }}">
@endif
<link rel="stylesheet" href="{{ asset('workbench/appearance.css') }}">
<link rel="stylesheet" href="{{ asset('workbench/scroll.css').'?v='.filemtime(public_path('workbench/scroll.css')) }}">
<link rel="stylesheet" href="{{ asset('workbench/surfaces.css') }}">
<link rel="stylesheet" href="{{ asset('workbench/records.css').'?v='.filemtime(public_path('workbench/records.css')) }}">
<link rel="stylesheet" href="{{ asset('workbench/notifications.css') }}">
<script>if (window.frameElement?.hasAttribute('data-workbench-form-frame')) document.documentElement.dataset.formFrame = '';</script>
<link rel="stylesheet" href="{{ asset('workbench/forms.css') . '?v=' . filemtime(public_path('workbench/forms.css')) }}">
<link rel="stylesheet" href="{{ asset('workbench/rate-radar.css') }}">
