<?php
/*
 * Copyright (C) 2009 - 2026 Internet Neutral Exchange Association Company Limited By Guarantee.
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

declare(strict_types=1);

namespace IXP\Http\Controllers;

use Auth, DB, Former, Gate, Log, Redirect;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\View\View;

use Illuminate\Http\{
    Request,
    RedirectResponse
};

use IXP\Http\Requests\RouteServerFilter\{ChangeOrderRequest, Store, ToggleEnableRequest};

use IXP\Models\{Aggregators\CustomerAggregator,
    Aggregators\RouteServerFilterAggregator,
    Customer,
    IrrdbPrefix,
    Router,
    RouteServerFilter,
    RouteServerFilterProd,
    Vlan};

use IXP\Utils\View\Alert\{
    Alert,
    Container as AlertContainer
};

/**
 * Route Server Filtering Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Http\Controllers
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class RsFilterController extends \Illuminate\Routing\Controller
{
    /**
     * Display the list of customers with Route Server Filters
     *
     * @return  View
     *
     * @throws AuthorizationException
     */
    public function listCustomers(): View
    {
        Gate::authorize( 'checkListCustomers', [ RouteServerFilter::class ] );

        return view( 'rs-filter/list-customers' )->with([
            "customers"         => Customer::select( DB::raw('cust.id, cust.name, COUNT("route_server_filters_prod.id") as prod_rules') )
                                        ->join('route_server_filters_prod', 'cust.id', '=', 'route_server_filters_prod.customer_id')
                                        ->groupBy( DB::raw('cust.id, cust.name') )
                                        ->orderBy('cust.name')
                                        ->get()
        ]);
    }

    /**
     * Display the list of Route Server Filter
     *
     * @param Customer $cust
     *
     * @return  View
     *
     * @throws AuthorizationException
     */
    public function list( Customer $cust ): View
    {
        Gate::authorize( 'listRsFilters', [ RouteServerFilter::class, $cust ] );

        return view( 'rs-filter/list' )->with([
            "rsFilters"         => RouteServerFilter::where( "customer_id" , $cust->id )
                ->orderBy( 'order_by' )->get(),
            "rsFiltersProd"     => RouteServerFilterProd::where( "customer_id" , $cust->id )
                ->orderBy( 'order_by' )->get(),
            "c"                 => $cust,
            'in_sync'           => RouteServerFilterAggregator::inSync( $cust ),
        ]);
    }

    /**
     * Revert changes
     */
    public function revert( Customer $cust ): RedirectResponse
    {
        Gate::authorize( 'revertRsFilters', [ RouteServerFilter::class, $cust ] );

        RouteServerFilterAggregator::revert( $cust );

        AlertContainer::push( "Staged changes reverted.", Alert::SUCCESS );
        return redirect( route( 'rs-filter@list', [ 'cust' => $cust->id ] ) );
    }

    /**
     * Commit changes
     */
    public function commit( Customer $cust ): RedirectResponse
    {
        Gate::authorize( 'commitRsFilters', [ RouteServerFilter::class, $cust ] );

        RouteServerFilterAggregator::commit( $cust );

        Log::notice( Auth::getUser()->username . ' commited route server filter changes' );
        AlertContainer::push( "Staged changes commited. " . config('ixp_fe.rs-filters.ttl' ), Alert::SUCCESS );
        return redirect( route( 'rs-filter@list', [ 'cust' => $cust->id ] ) );
    }


    /**
     * Allow to display the form to create a route server filter
     *
     * @param Request   $r
     * @param Customer  $cust
     *
     * @return  View
     *
     * @throws AuthorizationException
     */
    public function create( Request $r,  Customer $cust ): View
    {
        Gate::authorize( 'createRsFilter', [ RouteServerFilter::class, $cust ] );

        // if it was refused as nothing was chosen, don't choose 'All' for them: null selects the placeholder
        $vlanid     = $r->old() ? $r->old( 'vlan_id' ) : '0';
        $peer       = $r->old() ? $r->old( 'peer_id' ) : '0';
        $protocol   = $r->old( 'protocol');

        Former::populate( [
            'peer_id'               => $peer,
            'vlan_id'               => $vlanid,
            'protocol'              => $protocol    ?? "Null",
            'action_advertise'      => $r->old( 'action_advertise',   "Null"  ),
            'action_receive'        => $r->old( 'action_receive',     "Null"  ),
            'received_prefix'       => $r->old( 'received_prefix',     "*"     ),
            'advertised_prefix'     => $r->old( 'advertised_prefix',     "*"     ),
        ] );

        $advertisedPrefixes = [];
        if( ( $cust->maxprefixes ?? 0 ) < 2000 ) {
            $advertisedPrefixes = IrrdbPrefix::where( 'customer_id', $cust->id )
                ->where( 'protocol', $protocol )->get()->toArray();
        }

        $peers = array_merge( [ '0' => [ 'id' => '0', 'name' => "All Peers" ] ],
            CustomerAggregator::getByVlanAndProtocol( (int)$vlanid , (int)$protocol ) );

        // exclude this network
        foreach( $peers as $i => $p ) {
            if( $p['id'] === $cust->id ) {
                unset( $peers[$i] );
                break;
            }
        }

        return view( 'rs-filter/edit' )->with( [
            'rsf'                   => false,
            'c'                     => $cust,
            'vlans'                 => array_merge( [ '0' => [ 'id' => '0', 'name' => "All LANs" ] ], $this->getPublicPeeringVLANs( $cust->id ) ),
            'protocols'             => Router::$PROTOCOLS,
            'peers'                 => $peers,
            'advertisedPrefixes'    => $advertisedPrefixes,
            'prefixes'              => [
                'advertised' => $r->old( 'advertised_prefix' ) ?? '*',
                'received'   => $r->old( 'received_prefix' )   ?? '*',
            ],
        ] );
    }

    /**
     * Function to store A Route Server Filter object
     *
     * @param Store $r
     *
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function store( Store $r ): RedirectResponse
    {
        $cust = Customer::findOrFail( $r->custid );

        Gate::authorize( 'createRsFilter', [ RouteServerFilter::class, $cust ] );

        $rsf = RouteServerFilter::make( array_merge( $r->except( [ 'enabled', 'order_by' ] ),
            [
                'enabled'       => true,
                'order_by'      => RouteServerFilter::where( 'customer_id', $cust->id )
                        ->get()->max( 'order_by' ) +1,
            ]
        ));

        $rsf->customer_id = $cust->id;
        $rsf->save();

        Log::notice( Auth::getUser()->username . ' created a route server filter with ID ' . $rsf->id );
        AlertContainer::push( "Route Server Filter created", Alert::SUCCESS );
        return redirect( route( "rs-filter@list", [ "cust" => $cust->id ] )  );
    }

    /**
     * Allow to display the form to edit a route server filter
     *
     * @param Request             $r
     * @param RouteServerFilter   $rsf
     *
     * @return  View
     *
     * @throws AuthorizationException
     */
    public function edit( Request $r, RouteServerFilter $rsf ): View
    {
        Gate::authorize( 'update', $rsf );

        // if it was refused as nothing was chosen, don't choose 'All' for them: null selects the placeholder
        $vlanid     = $r->old() ? $r->old( 'vlan_id' ) : (string)( $rsf->vlan_id ?? '0' );
        $peerid     = $r->old() ? $r->old( 'peer_id' ) : (string)( $rsf->peer_id ?? '0' );
        $protocol   = $r->old( 'protocol',    $rsf->protocol ?? null );

        Former::populate( [
            'vlan_id'               => $vlanid,
            'protocol'              => $protocol    ?? "null",
            'peer_id'               => $peerid,
            'received_prefix_val'   => $r->old( 'received_prefix',           $rsf->received_prefix ),
            'advertised_prefix_val' => $r->old( 'advertised_prefix',         $rsf->advertised_prefix ),
            'action_advertise'      => $r->old( 'action_advertise',   $rsf->action_advertise ?? 'Null' ),
            'action_receive'        => $r->old( 'action_receive',     $rsf->action_receive ?? 'Null' ),
        ] );

        $vlans = $this->getPublicPeeringVLANs( $rsf->customer_id );
        $peers = CustomerAggregator::getByVlanAndProtocol( (int)$vlanid , (int)$protocol );

        // the filter's own peer and LAN may no longer be available, but must still be shown
        if( $rsf->vlan && !in_array( $rsf->vlan_id, array_column( $vlans, 'id' ), true ) ) {
            $vlans[] = $rsf->vlan->only( [ 'id', 'name' ] );
        }
        if( $rsf->peer && !in_array( $rsf->peer_id, array_column( $peers, 'id' ), true ) ) {
            $peers[] = $rsf->peer->only( [ 'id', 'name' ] );
        }

        return view( 'rs-filter/edit' )->with( [
            'rsf'       => $rsf,
            'c'         => $rsf->customer,
            'vlans'     => array_merge( [ '0' => [ 'id' => '0', 'name' => "All LANs" ] ], $vlans ),
            'protocols' => Router::$PROTOCOLS,
            'peers'     => array_merge( [ '0' => [ 'id' => '0', 'name' => "All Peers" ] ], $peers ),
            'prefixes'  => [
                'advertised' => $r->old( 'advertised_prefix', $rsf->advertised_prefix ) ?? '*',
                'received'   => $r->old( 'received_prefix',   $rsf->received_prefix )   ?? '*',
            ],
        ] );
    }

    /**
     * Function to update A Route Server Filter object
     *
     * @param Store             $r
     * @param RouteServerFilter $rsf
     *
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function update( Store $r, RouteServerFilter $rsf ): RedirectResponse
    {
        Gate::authorize( 'update', $rsf );

        $rsf->update( $r->all() );

        Log::notice( Auth::getUser()->username . ' updated a route server filter with ID ' . $rsf->id );
        AlertContainer::push( "Route Server Filter updated", Alert::SUCCESS );
        return redirect( route( "rs-filter@list", [ "cust" => $rsf->customer_id ] )  );
    }

    /**
     * Display the details of a Route Server Filter
     *
     * @param RouteServerFilter $rsf
     *
     * @return View
     *
     * @throws AuthorizationException
     */
    public function view( RouteServerFilter $rsf ): View
    {
        Gate::authorize( 'view', $rsf );

        return view( 'rs-filter/view' )->with( [
            'rsf'   => $rsf
        ] );
    }

    /**
     * Enable or disable a route server filter
     *
     * @param  RouteServerFilter    $rsf
     * @param  ToggleEnableRequest  $request
     *
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function toggleEnable( RouteServerFilter $rsf, ToggleEnableRequest $request ): RedirectResponse
    {
        Gate::authorize( 'toggleEnable', $rsf );

        $status = $request->enable ? 'enabled' : 'disabled';

        $rsf->enabled = $request->enable;
        $rsf->save();

        Log::notice( Auth::getUser()->username . ' ' . $status . ' a route server filter with ID ' . $rsf->id );
        AlertContainer::push( 'Route server filter ' . $status . '.', Alert::SUCCESS );
        return redirect( route( "rs-filter@list", [ "cust" => $rsf->customer_id ] ) );
    }

    /**
     * Change the order by of a route server filter (up/down)
     *
     * @param  RouteServerFilter  $rsf
     * @param  ChangeOrderRequest $request
     *
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function changeOrderBy( RouteServerFilter $rsf, ChangeOrderRequest $request ): RedirectResponse
    {
        Gate::authorize( 'changeOrder', $rsf );

        // Getting the list of all the route server filters for the customer
        $listRsf = RouteServerFilter::query()->where( "customer_id", $rsf->customer_id )
            ->orderBy( 'order_by' )->get();

        // Getting the index of the requested route server filter within the list
        $index = $listRsf->search( function ( $value, $key ) use ( $rsf ) {
            return $value->id === $rsf->id;
        });

        // Adding +1 (moving up) or -1 (moving down) to the index of the route serve filter
        $newIndex   = $request->up ? $index-1 : $index+1;
        $upText     = $request->up ? 'up' : 'down';

        // Check if the new index exist in the list
        if( !$listRsf->get( $newIndex ) ) {
            AlertContainer::push( "Not possible to move that route server filter " . $upText , Alert::DANGER );
            return redirect( route( "rs-filter@list", [ "cust" => $rsf->customer_id ] ) );
        }

        // Getting the route server filter object that we will have to switch
        $rsfToMove = $listRsf->get( $newIndex );

        $newOrder = $rsfToMove->order_by;
        $oldOrder = $rsf->order_by;

        // temporary order to avoid unique constrain violation
        $rsfToMove->order_by = 0;
        $rsfToMove->save();

        $rsf->order_by = $newOrder;
        $rsf->save();

        $rsfToMove->order_by = $oldOrder;
        $rsfToMove->save();

        AlertContainer::push( 'Route server filter moved ' . $upText, Alert::SUCCESS );
        return redirect( route( "rs-filter@list", [ "cust" => $rsf->customer_id ] ) );
    }

    /**
     * Function to Delete a route serve filter
     *
     * @param  RouteServerFilter  $rsf
     *
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function delete( RouteServerFilter $rsf ): RedirectResponse
    {
        Gate::authorize( 'delete', $rsf );
        $rsf->delete();

        Log::notice( Auth::getUser()->username." deleted the route server filter with the ID:" . $rsf->id );
        AlertContainer::push( 'Route server filter deleted.', Alert::SUCCESS );
        return Redirect::to( route( "rs-filter@list", [ "cust" => $rsf->customer_id ] ) );
    }

    /**
     * Return an array of all public peering vlans names where the array key is the vlan id.
     *
     * @param int $custid
     *
     * @return array
     */
    private function getPublicPeeringVLANs( int $custid ): array
    {
        return Vlan::select( [ 'vlan.id AS id', 'vlan.name' ] )
            ->leftJoin( 'vlaninterface AS vli', 'vli.vlanid', 'vlan.id' )
            ->leftJoin( 'virtualinterface AS vi', 'vi.id', 'vli.virtualinterfaceid' )
            ->where( 'vi.custid',  $custid )
            ->where( 'vlan.private',  false )
            ->where( 'vlan.peering_manager',  true )
            ->where( 'vli.rsclient',  true )
            ->orderBy( 'vlan.name' )->get()->keyBy( 'id' )->toArray();
    }
}