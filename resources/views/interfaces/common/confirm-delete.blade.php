{{--
    The attributes of a link that deletes an interface, after asking (see resources/js/confirm.js).

    $name     what it is, e.g. Physical Interface
    $related  (optional) whether it has a related interface, for resold customers, that can be deleted with it
    $type     (optional) the type of its switch port
    $fields   (optional) more to send
--}}
@php
    $of = match( (int)( $type ?? 0 ) ) { \IXP\Models\SwitchPort::TYPE_PEERING => 'fanout', \IXP\Models\SwitchPort::TYPE_FANOUT => 'peering', default => 'normal' };
    $related ??= false;
@endphp
data-ixp-title="Delete {{ $name }}" data-ixp-fields="{{ json_encode( $fields ?? (object)[] ) }}"
data-ixp-confirm="Do you really want to delete this {{ $name }}?{{ $related ? " It has a related {$of} interface." : '' }}"
@if( $related ) data-ixp-other="{{ json_encode( [ 'label' => "Delete with related {$of} interface", 'fields' => [ 'related' => 1 ] ] ) }}" @endif
