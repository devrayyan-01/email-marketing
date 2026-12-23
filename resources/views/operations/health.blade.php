@extends('sendportal::layouts.app')
@section('title', 'System health')
@section('heading', 'System health')
@section('content')
<div class="wb-section-heading mb-3"><h2>Service checks</h2><a class="btn btn-light" href="{{ url()->current() }}">Refresh</a></div>
<div class="table-responsive"><table class="table">
<thead><tr><th>Component</th><th>Result</th></tr></thead>
<tbody>@foreach($checks as $label=>$value)<tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>@endforeach</tbody>
</table></div>
@endsection
