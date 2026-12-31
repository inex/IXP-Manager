#
# ============= BEGIN IXP MANAGER GENERATED SECTION =============
#
# Generated on: {!! date('Y-m-d H:i:s') !!}.
#
# Parameters:
#
#   - group:  {!! $group !!}
#   - bcrypt: {!! $bcrypt !!}
#   - priv:   {!! $priv !!}
#   - users:  {!! implode( ',', $reqUsers ) !!}
#

@foreach( $users as $u )

user={!! $u->username !!} {
    member={!! $group !!}
    login = des "{!! '$' . $bcrypt . substr( $u->password, 3 ) !!}"
    # some devices still require PAP authentication
    pap = des "{!! '$' . $bcrypt . substr( $u->password, 3 ) !!}"
}

@endforeach


#
# =============== END IXP MANAGER GENERATED SECTION =============
#
