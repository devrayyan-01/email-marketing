<form method="post" class="insight-amount" action="{{ route('activity.insights.amount',[$kind,$r->id]) }}">
    @csrf
    <input class="form-control" name="amount" type="number" min="0" step="0.01" value="{{ $value }}" placeholder="0.00" aria-label="{{ $kind==='cost'?'Cost for '.$r->name:'Revenue for conversion '.$r->id }}" required>
    <button class="btn btn-light btn-sm">Save</button>
</form>
