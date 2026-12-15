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

namespace IXP\Http\Controllers\Customer;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Intervention\Image\Exceptions\ImageDecoderException;
use Intervention\Image\Format;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;
use IXP\Http\Controllers\Controller;
use IXP\Models\{Customer, Logo, User};
use IXP\Http\Requests\Customer\StoreLogoRequest as LogoRequest;
use IXP\Utils\View\Alert\{
    Alert,
    Container as AlertContainer
};

/**
 * Logo Controller
 *
 * Routes to access this controller are dependent on the controller being enabled.
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Http\Controllers\Customer
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class LogoController extends Controller
{
    /**
     * Display all the customers' logos`
     *
     * @return  View
     *
     * @throws
     */
    public function logos(): View
    {
        return view( 'customer/logos' )->with([
            'customers' => Customer::with( 'logo' )
                ->has( 'logo' )->orderBy( 'name' )->get(),
        ]);
    }

    /**
     * Display the form to create / edit / delete a member's logo
     *
     * @param int|null $id ID of the customer
     *
     * @return  View
     */
    public function manage( ?int $id = null ): View
    {
        $c = $this->loadCustomer( $id );

        return view( 'customer/logo/manage' )->with( [
            'c'                  => $c,
            'logo'               => $c->logo ?: false
        ] );
    }

    /**
     * Upload a customer's logo
     *
     * @param   LogoRequest $r instance of the current HTTP request
     *
     * @return  RedirectResponse
     * @throws
     */
    public function store( LogoRequest $r ): RedirectResponse
    {
        /** @var User $us */
        $us = Auth::getUser();
        $c = $this->loadCustomer( (int) $r->id );

        if( !$r->hasFile( 'logo' ) ) {
            abort(400);
        }

        $file   = $r->file('logo');
        try {
            $img    = ImageManager::usingDriver(GdDriver::class)
                ->decodePath( $file->getRealPath() );
        } catch (ImageDecoderException $e) {
            AlertContainer::push('The uploaded image could not be processed. Please check it.', 'error');
            return redirect()->back();
        }

        $img->scale(height: 80);
        $encodedImg = $img->encodeUsingFormat(Format::PNG);

        // remove old logo
        if( $oldLogo = $c->logo ) {
            // only perform file delete if no other customer has this logo
            if( Logo::whereStoredName($oldLogo->stored_name)->count() === 1 && file_exists( $oldLogo->fullPath() ) ) {
                @unlink( $oldLogo->fullPath() );
            }
            $oldLogo->delete();
        }

        $logo = new Logo();
        $logo->original_name  = $file->getClientOriginalName();
        $logo->stored_name    = sha1( $encodedImg->toString() ) . '-' . $c->id . '.png';
        $logo->uploaded_by    = $us->username;
        $logo->width          = $img->width();
        $logo->height         = $img->height();
        $logo->customer_id    = $c->id;
        $logo->save();

        $saveTo =  $logo->fullPath();

        if( !is_dir( dirname( $saveTo ) ) ) {
            @mkdir( dirname( $saveTo ), 0755, true );
        }

        $encodedImg->save( $saveTo );

        AlertContainer::push( "Logo uploaded.", Alert::SUCCESS );
        Log::info( sprintf( "Logo: file [%d|%s] uploaded by %s for the customer [%d|%s]", $logo->id, $logo->stored_name, $r->user()->username, $c->id, $c->name ) );

        return redirect( $us->isSuperUser() ? route( "customer@overview" , [ 'cust' => $c->id ] ) : route( "dashboard@index" ) );
    }

    /**
     * Delete a customer's logo
     *
     * @param int       $id
     *
     * @return  RedirectResponse
     *
     * @throws Exception
     */
    public function delete( int $id ) : RedirectResponse
    {
        /** @var User $us */
        $us = Auth::getUser();

        $c = $this->loadCustomer( $id );

        // do we have a logo?
        if( !( $oldLogo = $c->logo ) ) {
            AlertContainer::push( "Sorry, we could not find any logo for you.", Alert::DANGER );
            return redirect( '' );
        }

        if( file_exists( $oldLogo->fullPath() ) ) {
            @unlink( $oldLogo->fullPath() );
        }

        $oldLogo->delete();
        AlertContainer::push( "Logo deleted.", Alert::SUCCESS );
        Log::info( sprintf("%s deleted logo with ID %d for the customer [%d|%s]", Auth::getUser()->username, $oldLogo->id, $c->id, $c->name ) );

        return redirect( $us->isSuperUser() ? route( 'customer@overview', [ 'cust' => $c->id ] ) : route( 'dashboard@index' ) );
    }

    /**
     * Load a customer from the database with the given ID (or ID in request)
     *
     * @param int|null $id The customer ID
     *
     * @return Customer The customer object
     */
    private function loadCustomer( ?int $id ): Customer
    {
        /** @var User $us */
        $us = Auth::getUser();
        if( $us->isSuperUser() ) {
            return Customer::findOrFail( $id ?? $us->custid );
        }
        return Customer::findOrFail( Auth::getUser()->custid );
    }
}