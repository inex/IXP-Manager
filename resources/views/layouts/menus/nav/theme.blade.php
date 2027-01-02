{{-- Light or dark mode: see resources/js/theme.js --}}
<div class="dropdown-divider"></div>

<h6 class="dropdown-header">
    Appearance:
</h6>

@foreach( [ 'auto' => [ 'Automatic', 'fa-circle-half-stroke' ], 'light' => [ 'Light', 'fa-sun' ], 'dark' => [ 'Dark', 'fa-moon' ] ] as $theme => [ $name, $icon ] )
    <button type="button" class="dropdown-item" data-ixp-theme="{{ $theme }}" aria-pressed="false">
        <i class="fa fa-fw {{ $icon }}"></i> {{ $name }}
    </button>
@endforeach
