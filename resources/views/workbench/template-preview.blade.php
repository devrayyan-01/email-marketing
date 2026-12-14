@if($compact ?? false)<div class="wb-template-window">@endif
<iframe class="{{ ($compact ?? false) ? 'wb-template-thumb' : 'wb-template-preview' }}" loading="lazy" title="{{ __('Template preview') }}" sandbox referrerpolicy="no-referrer"
                srcdoc="&lt;meta http-equiv=&quot;Content-Security-Policy&quot; content=&quot;default-src 'none'; style-src 'unsafe-inline'; img-src https: data:;&quot;&gt;{{ $template->content }}"></iframe>
@if($compact ?? false)</div>@endif
