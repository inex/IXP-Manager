<?php

namespace IXP\Http\Controllers\Contact;

/*
 * Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee.
 * All Rights Reserved.
 *
 * This file is part of IXP Manager.
 *
 * IXP Manager is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation, version v2.0 of the License.
 *
 * IXP Manager is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE.  See the GNU General Public License for
 * more details.
 *
 * You should have received a copy of the GNU General Public License v2.0
 * along with IXP Manager.  If not, see:
 *
 * http://www.gnu.org/licenses/gpl-2.0.html
 */

use Auth, Former, Redirect, stdClass;

use Illuminate\Database\Eloquent\Builder;
use IXP\Rules\IsPhone;
use Illuminate\Http\{
    Request,
    RedirectResponse
};

use IXP\Models\{
    Aggregators\ContactGroupAggregator,
    Contact,
    ContactGroup,
    Customer,
    User
};

use IXP\Utils\Http\Controllers\Frontend\EloquentController;

use IXP\Utils\View\Alert\{
    Alert,
    Container as AlertContainer
};

/**
 * Contact Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Http\Controllers\Contact
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class ContactController extends EloquentController
{
    /**
     * The object being created / edited
     *
     * @var Contact
     */
    protected $object = null;

    /**
     * @inheritdoc
     */
    protected static $route_prefix = 'contact';

    /**
     * The minimum privileges required to access this controller.
     *
     * If you set this to less than the superuser, you need to manage privileges and access
     * within your own implementation yourself.
     *
     * @var int
     */
    public static $minimum_privilege = User::AUTH_CUSTADMIN;

    /**
     * This function sets up the frontend controller
     */
    #[\Override]
    public function feInit(): void
    {
        $this->feParams         = ( object )[
            'model'             => Contact::class,
            'pagetitle'         => 'Contacts',
            'titleSingular'     => 'Contact',
            'nameSingular'      => 'contact',
            'documentation'     => 'https://docs.ixpmanager.org/latest/usage/contacts/',
            'defaultAction'     => 'list',
            'defaultController' => 'ContactController',
            'listOrderBy'       => 'name',
            'listOrderByDir'    => 'ASC',
            'viewFolderName'    => 'contact',
        ];

        /** @var User $us */
        $us = Auth::getUser();
        switch( $privs = $us->privs() ) {
            case User::AUTH_SUPERUSER:
                $this->feParams->listColumns = [
                    'customer'  => [
                        'title'      => ucfirst( config( 'ixp_fe.lang.customer.one' ) ),
                        'type'       => self::$FE_COL_TYPES[ 'HAS_ONE' ],
                        'route'      => 'customer@overview',
                        'idField'    => 'custid'
                    ],
                    'name'      => 'Name',
                    'position'  => 'Position',
                    'email'     => 'Email',
                    'created_at'       => [
                        'title'     => 'Created',
                        'type'      => self::$FE_COL_TYPES[ 'DATETIME' ]
                    ],
                    'updated_at'       => [
                        'title'     => 'Updated',
                        'type'      => self::$FE_COL_TYPES[ 'DATETIME' ]
                    ]
                ];

                if( config('contact_group.types.ROLE') ) {
                    $this->feParams->listColumns = array_merge(
                        $this->feParams->listColumns,
                        [
                            'contact_roles'     => [
                                'title'         => 'Role',
                                'type'          => self::$FE_COL_TYPES[ 'LABEL' ],
                                'array'   => [
                                    'delimiter'         => ',',
                                    'replace'           => '',
                                    'index'             => 'name',
                                ]
                            ]
                        ]
                    );
                }
                break;

            case User::AUTH_CUSTADMIN || User::AUTH_CUSTUSER:
                $this->feParams->pagetitle = 'Your Contacts';

                $this->feParams->listColumns = [
                    'name'      => 'Name',
                    'position'  => 'Position',
                    'email'     => 'Email',
                    'phone'     => 'Phone',
                    'created_at'       => [
                        'title'     => 'Created',
                        'type'      => self::$FE_COL_TYPES[ 'DATETIME' ]
                    ],
                ];
                break;

            default:
                $this->unauthorized();
        }

        // display the same information in the view as the list
        if( $privs === User::AUTH_SUPERUSER ) {
            $this->feParams->viewColumns = array_merge(
                $this->feParams->listColumns,
                [
                    'phone'     => 'Phone',
                    'mobile'    => 'Mobile',
                    'notes'     => [
                        'title'         => 'Notes',
                        'type'          => self::$FE_COL_TYPES[ 'PARSDOWN' ]
                    ]
                ]
            );
        } else {
            $this->feParams->viewColumns = $this->feParams->listColumns;
        }
    }

    /**
     * Gets a listing of contacts or a single one if an ID is provided
     *
     * @param stdClass $feParams
     * @param int|null $id     id of contact
     * @param int|null $role   id of a role in ROLE contact group
     * @param int|null $cgid   id of an option in any contact group
     *
     * @return array
     */
    private function getFeList( stdClass $feParams, ?int $id = null, ?int $role = null, ?int $cgid = null ): array
    {
        /** @var User $us */
        $us = Auth::getUser();
        $isSuperUser = $us->isSuperUser();
        $query = Contact::select( [ 'contact.*', 'cust.name AS customer', 'cust.id AS custid' ])
            ->leftJoin( 'cust', 'cust.id', 'contact.custid'  )
            ->when( $id , function ( Builder $query, $id ) {
                return $query->where('contact.id', $id );
            })
            ->when( !$isSuperUser, function ( Builder $query ) {
                return $query->where('cust.id', Auth::getUser()->custid );
            })
            ->when( $feParams->listOrderBy , function( Builder $q, $orderby ) use ( $feParams )  {
                return $q->orderBy( $orderby, $feParams->listOrderByDir ?? 'ASC');
            });

        if( config('contact_group.types.ROLE') ) {
            $groupid = $role ?: ($cgid ?: null);
            $query->when( $groupid , function ( Builder $query, $groupid ) {
                return $query->leftJoin( 'contact_to_group', function( $join ) {
                    $join->on( 'contact.id', 'contact_to_group.contact_id');
                })->where('contact_to_group.contact_group_id', $groupid );
            });

            if( $isSuperUser ) {
                $query->with( 'contactRoles', 'contactGroups' );
            }
        }
        return $query->get()->toArray();
    }

    /**
     * Provide array of rows for the list action and view action
     *
     * @param int|null $id The `id` of the row to load for `view` action`. `null` if `listAction`
     *
     * @return array
     *
     * @throws
     */
    #[\Override]
    protected function listGetData( ?int $id = null ): array
    {
        $role = $cg = null;
        $cgs = [];

        if( config('contact_group.types.ROLE') ) {
            // The contact group list page allows lookup by cgid even if an option is inactive.
            // So be slightly lenient here, and just check that a filter role or filter cgid exists
            // in complete list of options (not just the active ones)
            $allGroups = ContactGroupAggregator::getGroupNamesTypeArray();

            // does role option exist?
            if( !in_array( $role = request()->role, array_column( $allGroups[ "ROLE" ] ?? [], 'id' ), false ) ) {
                $role = null;
            }

            // Check if cgid refers to an actual cg
            if( $cg = request()->cgid ) {
                // flatten the multi dimensional array
                foreach( $allGroups as $gname => $goptions ) {
                    foreach( $goptions as $option ){
                        $cgs[ $option['id'] ] = $option[ 'name' ];
                    }
                }

                // does cgid option exist?
                if( !array_key_exists( $cg, $cgs ) ) {
                    $cg = null;
                }
            }

            // The page shows a dropdown of active 'role' contact groups. Load them specifically here for display.
            $activeRoles   = ContactGroupAggregator::getGroupNamesTypeArray( 'ROLE', null , true);

            $this->data[ 'params' ] = [
                'role'              => $role,
                'roles'             => $activeRoles[ "ROLE" ] ?? [],
                'cg'                => $cg,
                'contactGroups'     => $cgs,
            ];
        } else {
            // in this branch these are all null or empty
            $this->data[ 'params' ] = [
                'role'              => $role,
                'roles'             => [],
                'cg'                => $cg,
                'contactGroups'     => $cgs,
            ];
        }

        return $this->getFeList( $this->feParams, $id, $role, $cg );
    }

    /**
     * @inheritdoc
     */
    #[\Override]
    protected function preView(): void
    {
        /** @var User $us */
        $us = Auth::getUser();
        if( $us->custid !== (int)$this->data[ 'item' ][ 'custid' ]  && !$us->isSuperUser() ) {
            $this->unauthorized();
        }

        if( isset( $this->data[ 'item' ][ 'contact_groups' ] ) && count( $this->data[ 'item' ][ 'contact_groups' ] ) ) {
            $this->feParams->viewColumns = array_merge(
                $this->feParams->viewColumns,
                [
                    'contact_groups'     => [
                        'title'         => 'Group',
                        'type'          => self::$FE_COL_TYPES[ 'LABEL' ],
                        'array'   => [
                            'delimiter'         => ',',
                            'replace'           => '<br/>',
                            'array_index'       => [
                                'type', 'name'
                            ]
                        ]
                    ]
                ]
            );
        }
    }

    /**
     * Display the form to add/edit an object
     *
     * @return (Contact|array|mixed)[]
     *
     * @throws
     *
     * @psalm-return array{object: Contact, groupsForContact: array<never, never>, custs: mixed, roles: mixed, allGroups: mixed}
     */
    #[\Override]
    protected function createPrepareForm(): array
    {
        $this->setRedirectSession();
        $data = $this->getContactsData();

        if( $cust = Customer::find( request()->cust ) ) {
            Former::populate( [
                'custid'                    => $cust->id,
            ] );
        }

        return [
            'object'                => $this->object,
            'groupsForContact'      => [],
            'custs'                 => Customer::orderBy( 'name' )->get(),
            'roles'                 => $data[ 'roles' ],
            'allGroups'             => $data[ 'allGroups' ],
        ];
    }

    /**
     * Function to do the actual validation and storing of the submitted object.
     *
     * @param Request $r
     *
     * @return RedirectResponse|true
     *
     * @throws
     */
    #[\Override]
    public function doStore( Request $r ): bool|RedirectResponse
    {
        /** @var User $us */
        $us = Auth::getUser();

        $this->checkForm( $r );
        $custid = $us->isSuperUser() ? $r->custid : $us->custid;

        if( $this->hasFullGroup( $r, (int)$custid ) ) {
            return redirect( route( self::route_prefix() . '@create' ) )->withInput();
        }

        $this->object = Contact::make(
            array_merge( $r->all(), [
                'creator'       => $us->username,
                'lastupdatedby' => Auth::id()
            ] )
        );
        $this->object->custid = $custid;
        $this->object->save();

        $this->syncGroups( $r );

        return true;
    }

    /**
     * Display the form to edit an object
     *
     * @param int $id ID of the row to edit
     *
     * @return array
     *
     * @throws
     *
     * @psalm-return array{object: mixed, groupsForContact: mixed, custs: mixed, roles: mixed, allGroups: mixed}
     */
    #[\Override]
    protected function editPrepareForm( int $id ): array
    {
        /** @var User $us */
        $us = Auth::getUser();

        $this->setRedirectSession();
        $this->object   = Contact::findOrFail( $id );
        $data           = $this->getContactsData();

        if( $us->custid !== $this->object->customer->id && !$us->isSuperUser() ){
            $this->unauthorized();
        }

        $contactDetail = [
            'name'                      => request()->old( 'name',      $this->object->name     ),
            'position'                  => request()->old( 'position',  $this->object->position ),
            'custid'                    => request()->old( 'custid',    $this->object->custid   ),
            'email'                     => request()->old( 'email',     $this->object->email    ),
            'phone'                     => request()->old( 'phone',     $this->object->phone    ),
            'mobile'                    => request()->old( 'mobile',    $this->object->mobile   ),
            'notes'                     => request()->old( 'notes',     $this->object->notes    ),
        ];

        $contactGroupDetail = [];
        $contactGroup       =  ContactGroupAggregator::getGroupNamesTypeArray( null, $this->object->id );

        foreach( $data[ 'allGroups' ] as $gname => $gvalue ) {
            foreach( $gvalue as $g ){
                $contactGroupDetail[ $gname . '_' . $g[ 'id' ] ] =  request()->old( $gname . '_' . $g[ 'id' ] , isset( $contactGroup[ $gname ][  $g[ 'id' ] ] ) ? '1' : '0' ) ;
            }
        }

        Former::populate( array_merge( $contactDetail, $contactGroupDetail ) );

        return [
            'object'                => $this->object,
            'groupsForContact'      => $this->object->contactGroupsAll()->get()->keyBy( 'id' )->toArray(),
            'custs'                 => Customer::orderBy( 'name' )->get(),
            'roles'                 => $data[ 'roles' ],
            'allGroups'             => $data[ 'allGroups' ],
        ];
    }

    /**
     * Function to do the actual validation and storing of the submitted object.
     *
     * @param Request   $r
     * @param int       $id
     *
     * @return RedirectResponse|true
     *
     * @throws
     */
    #[\Override]
    public function doUpdate( Request $r, int $id ): bool|RedirectResponse
    {
        /** @var User $us */
        $us = Auth::getUser();

        $this->object = Contact::findOrFail( $id );
        if( !$us->isSuperUser() && $us->custid !== $this->object->customer->id ) {
            $this->unauthorized();
        }

        $this->checkForm( $r );

        $custid = $us->custid;

        if( $us->isSuperUser() ) {
            $custid = $r->custid;
        }

        if( $this->hasFullGroup( $r, (int)$custid ) ) {
            return redirect( route( self::route_prefix() . '@edit', [ 'id' => $this->object->id ] ) )->withInput();
        }

        $this->object->fill( array_merge( $r->except( 'creator' ), [ 'lastupdatedby' => Auth::id() ] ) );

        $this->object->custid = $custid;
        $this->object->save();

        $this->syncGroups( $r );

        return true;
    }

    /**
     * @inheritdoc
     *
     * @return null|string
     */
    #[\Override]
    protected function postStoreRedirect(): string|null
    {
        /** @var User $us */
        $us = Auth::getUser();

        if( !$us->isSuperUser() ) {
            return route( 'contact@list' );
        }

        $redirect = session()->get( "contact_post_store_redirect" );
        session()->remove( "contact_post_store_redirect" );

        // retrieve the customer ID
        if( $redirect === 'customer@overview' ) {
            return route( 'customer@overview' , [ 'cust' => $this->object->custid , 'tab' => 'contacts' ] );
        }

        return null;
    }

    /**
     * Function which can be over-ridden to perform any pre-deletion tasks
     *
     * You can stop the deletion by returning false but you should also add a
     * message to explain why (to the AlertContainer).
     *
     * The object to be deleted is available via `$this->object`
     *
     * @return bool Return false to stop / cancel the deletion
     */
    #[\Override]
    protected function preDelete(): bool
    {
        /** @var User $us */
        $us = Auth::getUser();

        session()->remove( 'ixp_contact_delete_custid' );
        if( $us->isSuperUser() ) {
            // keep the customer ID for redirection on success
            $this->request->session()->put( "ixp_contact_delete_custid", $this->object->customer->id );
        } elseif( $this->object->customer->id !== $us->custid ) {
            AlertContainer::push( 'You are not authorised to delete this contact.', Alert::DANGER );
            return false;
        }

        $this->object->contactGroupsAll()->detach();
        return true;
    }

    /**
     * Allow D2F implementations to override where the post-delete redirect goes.
     *
     * To implement this, have it return a valid route url (e.g. `return route( "route-name" );`
     *
     * @return string
     */
    #[\Override]
    protected function postDeleteRedirect(): ?string
    {
        // retrieve the customer ID
        if( strpos( request()->headers->get('referer', "" ), "customer/overview" ) ) {
            if( $custid = $this->request->session()->get( "ixp_contact_delete_custid" ) ) {
                $this->request->session()->remove( "ixp_contact_delete_custid" );
                return route( "customer@overview", [ "cust" => $custid, "tab" => "contacts" ] );
            }
        }
        return route( 'contact@list' );
    }

    /**
     * Check if the form is valid
     *
     * @param $r
     *
     * @return void
     */
    #[\Override]
    public function checkForm( Request $r ): void
    {
        $rules = [
            'name'                  => 'required|string|max:255',
            'position'              => 'nullable|string|max:50',
            'email'                 => 'nullable|string|email|max:255',
            'phone'                 => ['nullable', 'string', 'max:25', new IsPhone()],
            'mobile'                => ['nullable', 'string', 'max:25', new IsPhone()],
            'notes'                 => 'nullable|string|max:255',
            'roles'                 => 'nullable|array',
            'roles.*'               => 'integer',
        ];

        /** @var User $us */
        $us = Auth::getUser();
        if( $us->isSuperUser() ){
            $rules = array_merge( $rules,
                [ 'custid' => 'required|integer|exists:cust,id' ]
            );
        }

        $r->validate( $rules );
    }

    /**
     * Set the session in order to redirect to the good location
     *
     * @return void
     */
    private function setRedirectSession(): void
    {
        session()->remove( "contact_post_store_redirect" );

        // check if we come from the customer overview or the contact list
        if( strpos( request()->headers->get('referer', '' ), "customer/overview" ) ) {
            session()->put( 'contact_post_store_redirect',     'customer@overview' );
            session()->put( 'contact_post_store_redirect_cid', request()->cust );
        } else {
            session()->put( 'contact_post_store_redirect', 'contact@list' );
            session()->put( 'contact_post_store_redirect_cid', null );
        }
    }

    /**
     * Get the roles and groups for the form
     *
     * @return array
     */
    private function getContactsData(): array
    {
        $groups = $this->groupsOnForm();
        return [ 'roles' => $groups[ ContactGroup::TYPE_ROLE ] ?? [], 'allGroups' => $groups ];
    }

    /**
     * The contact groups that are on the form for this user: only those that are active, and whose type is configured.
     *
     * Customer admins only see the roles.
     *
     * @return array<string, array<int, array{id: int, name: string}>> by type and then ID
     */
    private function groupsOnForm(): array
    {
        /** @var User $us */
        $us     = Auth::getUser();
        /** @var mixed $config - as the configuration file is optional */
        $config = config( 'contact_group.types' );
        $types  = is_array( $config ) ? array_keys( $config ) : [];

        if( !$us->isSuperUser() ) {
            $types = array_intersect( $types, [ ContactGroup::TYPE_ROLE ] );
        }

        return array_intersect_key( ContactGroupAggregator::getGroupNamesTypeArray( null, null, true ), array_flip( $types ) );
    }

    /**
     * The IDs of the groups that were on the form, and of those which were chosen.
     *
     * @param Request $r
     *
     * @return array{0: int[], 1: int[]}
     */
    private function submittedGroups( Request $r ): array
    {
        $onForm = array_merge( ...array_map( array_keys( ... ), array_values( $this->groupsOnForm() ) ) );
        return [ $onForm, array_intersect( $onForm, array_map( intval( ... ), $r->roles ?? [] ) ) ];
    }

    /**
     * Would the contact be added to a group that already has as many of the customer's contacts as is allowed?
     *
     * @param Request $r
     * @param int     $custid
     *
     * @return bool
     */
    private function hasFullGroup( Request $r, int $custid ): bool
    {
        [ , $chosen ] = $this->submittedGroups( $r );

        foreach( ContactGroup::whereIn( 'id', $chosen )->where( 'limited_to', '!=', 0 )->get() as $group ) {
            $others = $group->contacts()->where( 'contact.custid', $custid )->where( 'contact.id', '!=', $this->object->id ?? 0 );

            if( !$this->object?->contactGroupsAll->contains( 'id', $group->id ) && $others->count() >= $group->limited_to ) {
                AlertContainer::push( "Contact group " . $group->type . " : " . $group->name . " has a limited membership and is full." , Alert::DANGER );
                return true;
            }
        }

        return false;
    }

    /**
     * Add the contact to the groups that were chosen, and remove it from the others that were on the form.
     *
     * It stays in any group that was not on the form, as the user could not see it.
     *
     * @param Request $r
     */
    private function syncGroups( Request $r ): void
    {
        [ $onForm, $chosen ] = $this->submittedGroups( $r );
        $current = $this->object->contactGroupsAll()->pluck( 'contact_group.id' )->all();

        $this->object->contactGroupsAll()->detach( array_diff( array_intersect( $onForm, $current ), $chosen ) );
        $this->object->contactRoles()->attach( array_diff( $chosen, $current ) );
    }
}
