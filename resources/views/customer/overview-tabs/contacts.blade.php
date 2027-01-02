
<table class="table table-striped collapse w-100" data-ixp-list="plain">
    <thead class="table-light">
        <tr>
            <th>
                Name
            </th>
            <th>
                Email
            </th>
            <th>
                Phone
            </th>
            <th>
                Role(s)
            </th>
            <th>
                Actions
                <a id="contacts-add-btn" class="btn btn-white btn-sm ms-2" href="{{ route( 'contact@create', [ 'cust' => $c->id ] ) }}">
                    <i class="fa fa-plus"></i>
                </a>
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach( $c->contacts as $co )
            <tr>
                <td>
                    {{ $co->name }}
                </td>
                <td>
                    {{ $co->email }}
                </td>
                <td>
                    {{ $co->phone }}
                    @if( $co->phone && $co->mobile )
                        /
                    @endif
                    {{ $co->mobile }}
                </td>
                <td>
                    @foreach( $co->contactRoles as $group )
                        <span class="badge text-bg-info">
                            {{ $group->name }}
                        </span>
                    @endforeach
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <a class="btn btn-white" id="cont-list-edit-{{ $co->id }}"href="{{ route( "contact@edit", [ "id" => $co->id ] ) }}">
                            <i class="fa fa-pencil"></i>
                        </a>
                        <a class="btn btn-white" id="btn-delete-{{ $co->id }}" href="{{ route( 'contact@delete' , [ 'id' => $co->id ]  ) }}" title="Delete" data-ixp-confirm="Do you really want to delete this contact?" data-ixp-title="Delete Contact">
                            <i class="fa fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>