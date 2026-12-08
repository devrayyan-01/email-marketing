<div class="wb-records wb-records-gallery" role="region" aria-label="{{ __('Email templates') }}" tabindex="0">
    @if($templates->isEmpty())
        <p class="wb-empty-record">@include('workbench.empty', ['message' => __('No email templates')])</p>
    @else
        <div class="row">
            @foreach($templates as $template)
                <div class="col-lg-4 col-md-6 col-sm-12">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span>{{ $template->name }}</span>
                            @unless($template->is_in_use)
                                <form action="{{ route('sendportal.templates.destroy', $template->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <a class="btn btn-xs btn-light" href="{{ route('sendportal.templates.edit', $template->id) }}">{{ __('Edit') }}</a>
                                    <button class="btn btn-xs btn-light" type="submit">{{ __('Delete') }}</button>
                                </form>
                            @endunless
                        </div>
                        <div class="card-body">
                            @include('sendportal::templates.partials.griditem')
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
{{ $templates->links() }}
