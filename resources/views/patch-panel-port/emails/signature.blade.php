
@if( trim( $ppp->patchPanel->locationDescription() ) !== '' || trim( $ppp->patchPanel->location_notes ) !== '' )
#### Notes for the Colocation Provider

{{ config( 'identity.orgname' ) }}'s records include the following notes to help identify the above patch panel:

@if( trim( $ppp->patchPanel->locationDescription() ) !== '' )
{{ $ppp->patchPanel->locationDescription() }}
@endif

@if( trim( $ppp->patchPanel->location_notes ) !== '' )
{{$ppp->patchPanel->location_notes}}
@endif

@endif


Kind regards,

{{ config( 'identity.name' ) }}

{{ config( 'identity.support_email' ) }} / {{ config( 'identity.support_phone' ) }}

