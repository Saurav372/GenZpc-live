@props(['id', 'title', 'subtitle' => null, 'kind' => 'drawer', 'action' => null, 'submit' => 'Save', 'enctype' => null, 'open' => false])
<dialog id="{{ $id }}" {{ $attributes->class(['sheet', $kind]) }} aria-labelledby="{{ $id }}-title" @if($open) data-autoopen @endif>
@if($action)
<form method="post" action="{{ $action }}" class="sheet-frame" @if($enctype) enctype="{{ $enctype }}" @endif>@csrf
@else
<div class="sheet-frame">
@endif
<div class="sheet-head"><div><h2 id="{{ $id }}-title">{{ $title }}</h2>@if($subtitle)<p data-text="subtitle">{{ $subtitle }}</p>@endif</div>
<button type="button" class="sheet-x" data-close aria-label="Close">@include('admin-icon', ['name' => 'close', 'size' => 20])</button></div>
<div class="sheet-body">{{ $slot }}</div>
<div class="sheet-foot">
@isset($footer)
{{ $footer }}
@else
<button type="button" class="ghost" data-close>{{ $action ? 'Cancel' : 'Close' }}</button>
@if($action)<button type="submit" class="yellow">{{ $submit }}</button>@endif
@endisset
</div>
@if($action)
</form>
@else
</div>
@endif
</dialog>
