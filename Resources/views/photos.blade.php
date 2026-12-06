@if (! empty($photos))
<ul class="photos-crud">
    @foreach ($photos as $photo)
    <li id="photos_{{ $photo->{$primary_key} }}">
        <div class="photo-box">
            <a href="{{ $photo->image_url }}" @if ($title_field !== null && isset($photo->{$title_field})) title="{{ $photo->{$title_field} }}" @endif target="_blank" class="color-box" rel="color-box" tabindex="-1"><img src="{{ $photo->thumbnail_url }}" width="90" height="60" class="basic-image" alt="" /></a>
            @if ($title_field !== null)
            <textarea class="ic-title-field" data-id="{{ $photo->{$primary_key} }}" autocomplete="off">{{ $photo->{$title_field} }}</textarea>
            <div class="clear"></div>
            @endif
            @if ($has_priority_field)
            <div class="move-box"></div>
            @endif
            @if (! $unset_delete)
            <div class="delete-box">
                <a href="#" data-url="{{ $photo->delete_url }}" class="delete-anchor" tabindex="-1">{{ $lang['list_delete'] ?? 'Delete' }}</a>
            </div>
            @endif
            <div class="clear"></div>
        </div>
    </li>
    @endforeach
</ul>
<div class="clear"></div>
@endif
