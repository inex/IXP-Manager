
<table class="table table-striped collapse w-100" data-ixp-list="plain">
   <thead class="table-light">
       <tr>
           <th>
               Description
           </th>
           <th>
               Location
           </th>
           <th>
               Console Server
           </th>
           <th>
               Port
           </th>
       </tr>
   </thead>
   <tbody>
       @foreach( $c->consoleServerConnections as $csc )
           @php
               $consoleServer = $csc->consoleServer;
           @endphp
           <tr>
               <td>
                   {{ $csc->description }}
               </td>
               <td>
                   {!! $consoleServer ? e( $consoleServer->cabinet->location->name ) : "" !!}
               </td>
               <td>
                   {!! $consoleServer ? e( $consoleServer->name ) : "" !!}
               </td>
               <td>
                   {{ $csc->port }}
               </td>
           </tr>
       @endforeach
   </tbody>
</table>