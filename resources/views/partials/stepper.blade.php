<div class="stepper {{ $class ?? '' }}">
    <button type="button" data-step="-1" aria-label="Kurangi">@include('partials.icon', ['name' => 'minus', 'size' => 20, 'stroke' => 2])</button>
    <input type="number" inputmode="numeric" name="{{ $name }}" id="{{ $id ?? $name }}" value="{{ $value }}" min="{{ $min ?? 0 }}" @isset($max) max="{{ $max }}" @endisset @isset($attrs) {!! $attrs !!} @endisset @if($required ?? true) required @endif>
    <button type="button" data-step="1" aria-label="Tambah">@include('partials.icon', ['name' => 'plus', 'size' => 20, 'stroke' => 2])</button>
</div>
