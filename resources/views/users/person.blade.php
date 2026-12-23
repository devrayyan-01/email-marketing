<span class="access-person">
    <span class="access-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
    <span>{{ $member->name }}@if($member->id === auth()->id()) (you)@endif<small>{{ $member->email }}</small></span>
</span>
