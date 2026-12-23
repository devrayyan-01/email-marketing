@extends('sendportal::layouts.app')
@section('title', 'Preview · '.$campaign->name)
@section('heading', 'Preview for '.$lead->email)
@section('content')
<p><a href="{{ route('sendportal.campaigns.tools.testing', $campaign->id) }}">Back to testing centre</a></p>
<p><strong>Subject:</strong> {{ $subject }}</p>
<p>Use the width control to inspect the mobile layout. Links and images are shown as saved; external links are not checked.</p>
<label for="preview-width">Preview width</label><select id="preview-width" class="form-control mb-3" style="max-width:12rem" onchange="document.getElementById('preview-frame').style.width=this.value"><option value="100%">Desktop</option><option value="390px">Mobile · 390 px</option></select>
<iframe id="preview-frame" title="Personalized email preview" sandbox="" srcdoc="{{ $html }}" style="width:100%;max-width:100%;height:44rem;border:1px solid #ccc;background:white"></iframe>
@endsection
