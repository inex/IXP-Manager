<div class="col-sm-12">
    <h3>
        Contacts
    </h3>
    <table class="table table-striped w-100" data-ixp-list="plain">
        <thead class="table-light">
            <tr>
                <th>
                    Name
                </th>
                <th>
                    E-Mail
                </th>
                <th>
                    {{ ucfirst( config( 'ixp_fe.lang.customer.one' ) ) }}
                </th>
                <th>
                    Created
                </th>
            </tr>
        </thead>
        <tbody>
            @foreach( $results[ 'contacts' ] as $contact )
                                <tr>
                    <td>
                        <a href="{{ route( "customer@overview" , [ 'cust' => $contact->custid, 'tab' => 'contacts' ] ) }}">
                            {{ $contact->name }}
                        </a>
                    </td>
                    <td>
                        {{ $contact->email }}
                    </td>
                    <td>
                        <a href="{{ route( "customer@overview" , [ 'cust' => $contact->custid ] ) }}">
                            {{ $contact->customer->name }}
                        </a>
                    </td>
                    <td>
                        {{ $contact->created_at }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>