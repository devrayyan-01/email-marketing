@php($names = \App\Services\Audience\AudienceTags::listNames($tag))
<details class="wb-list-tags">
    <summary class="wb-tags" aria-label="Edit tags for {{ $tag->name }}">
        @foreach($names as $name)
            @include('workbench.tag', ['tag'=>(object)['name'=>$name,'id'=>crc32($name)]])
        @endforeach
        <span class="btn btn-light btn-sm">{{ $names ? 'Edit tags' : 'Add tags' }}</span>
    </summary>
    <form method="post" action="{{ route('audience.lists.purpose', $tag->id) }}">
        @csrf
        @include('workbench.tag-editor', ['initial'=>$names,'inline'=>true])
        <button type="submit" class="btn btn-sm btn-light">Save tags</button>
    </form>
</details>
