@if($directory['pages'] > 1)
    <div class="mt-3">
        @for($p = 1; $p <= $directory['pages']; $p++)
            <a href="{{ request()->fullUrlWithQuery(['page' => $p]) }}" class="{{ $p === $directory['page'] ? 'font-weight-bold' : '' }}">{{ $p }}</a>
        @endfor
    </div>
@endif
