@if( $adminState === 1 )
    <span class="badge badge-success">
        Up
    </span>
@elseif( $adminState === 2 )
    <span class="badge badge-danger">
        Down
    </span>
@elseif( $adminState === 3 )
    <span class="badge badge-warning">
        Testing
    </span>
@endif
    &nbsp;/&nbsp;
@if( $operState === 1 )
    <span class="badge badge-success">
        Up
    </span>
@elseif( $operState === 2 )
    <span class="badge badge-danger">
        Down
      </span>
@elseif( $operState === 3 )
    <span class="badge badge-warning">
        Testing
    </span>
@elseif( $operState === 4 )
    <span class="badge badge-warning">
        Unknown
    </span>
@elseif( $operState === 5 )
    <span class="badge badge-warning">
        Dormant
    </span>
@elseif( $operState === 6 )
    <span class="badge badge-info">
        Not Present
    </span>
@elseif( $operState === 7 )
    <span class="badge badge-warning">
        Lower Layer Down
    </span>
@endif