<?php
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

declare(strict_types=1);

namespace Tests\Browser;

use IXP\Models\SwitchPort;

use Laravel\Dusk\Browser;

use Tests\DuskTestCase;

/**
 * Test Switch Port Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class SwitchPortControllerTest extends DuskTestCase
{
    /**
     * Test the switch port (add, edit, delete)
     *
     * @return void
     *
     * @throws \Throwable
     */
    public function testSwitchPort(): void
    {
        $this->browse( function ( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                    ->visit( '/logout' )
                    ->visit( '/login' )
                    ->type( 'username', 'travis' )
                    ->type( 'password', 'travisci' )
                    ->press( '#login-btn' )
                    ->waitForLocation( '/admin/dashboard' )
                    ->visit( route( 'switch-port@list' ) );

            /**
             * Test view Switch information
             */
            $sps = SwitchPort::select( [
                'sp.*',
                's.id AS switchid', 's.name AS switchname'
            ] )
                ->from( 'switchport AS sp' )
                ->leftJoin( 'switch AS s', 's.id', 'sp.switchid')
                ->get()->toArray();

            $sp = SwitchPort::whereId( reset($sps )[ "id" ] )->first();

            $this->assertInstanceOf( SwitchPort::class, $sp );

            $browser->press( "#e2f-list-view-" . $sp->id )
                    ->waitForText( "Details for switch port: " . $sp->switcher->name . " :: " . $sp->name . " (DB ID: " . $sp->id . ")" );

            $browser->press( "#e2f-list-a" )
                    ->waitForLocation( route( 'switch-port@list' ) );


            /**
             * Test add Switch port form
             */

            $browser->press( "#create-switch-port" )
                    ->waitForText( "Create Switch Port" );

            // Fill the form with new value
            $browser->select(   'switchid', 2   )
                    ->select(   'type',     1   )
                    ->type(     'numfirst', '1' )
                    ->type(     'numports', '5' )
                    ->type(     'prefix',   'travistest%d');

            $browser->driver->executeScript('window.scrollTo(0, 3000);');

            $browser->click( "#generate-btn" );

            $browser->driver->executeScript('window.scrollTo(0, 3000);');

            $browser->click( "#btn-submit" )
                    ->waitForLocation( route( 'switch-port@list' ) )
                    ->assertSee( "Switch Port created" );

                $newSp = SwitchPort::whereName( 'travistest1' )->first();

                // test added data in database against expected values
                $this->assertInstanceOf( SwitchPort::class, $newSp );

                $this->assertEquals( "travistest1",     $newSp->name                    );
                $this->assertEquals( 2,                 $newSp->switchid                );
                $this->assertEquals( 1,                 $newSp->type                    );
                $this->assertEquals( true,              $newSp->active                  );
                $this->assertEquals( null,              $newSp->ifIndex                 );
                $this->assertEquals( null,              $newSp->ifName                  );
                $this->assertEquals( null,              $newSp->ifAlias                 );
                $this->assertEquals( null,              $newSp->ifHighSpeed             );
                $this->assertEquals( null,              $newSp->ifMtu                   );
                $this->assertEquals( null,              $newSp->ifPhysAddress           );
                $this->assertEquals( null,              $newSp->ifAdminStatus           );
                $this->assertEquals( null,              $newSp->ifOperStatus            );
                $this->assertEquals( null,              $newSp->ifLastChange            );
                $this->assertEquals( null,              $newSp->lastSnmpPoll            );
                $this->assertEquals( null,              $newSp->lagIfIndex              );
                $this->assertEquals( null,              $newSp->mauType                 );
                $this->assertEquals( null,              $newSp->mauState                );
                $this->assertEquals( null,              $newSp->mauAvailability         );
                $this->assertEquals( null,              $newSp->mauJacktype             );
                $this->assertEquals( null,              $newSp->mauAutoNegSupported     );
                $this->assertEquals( null,              $newSp->mauAutoNegAdminState    );

                $browser->type( '#table-list_filter input', 'travistest');
            /**
             * Test edit Switch port form
             */
            $browser->press( "#e2f-list-edit-" . $newSp->id )
                    ->waitForText( "Edit Switch" );

            // test that form is filled with all and the correct object information
            $browser->assertSelected(   'switchid',     2 )
                    ->assertInputValue( 'name',         "travistest1" )
                    ->assertSelected(   'type',         1 )
                    ->assertChecked(    'active' );

            // submit unchanged form
            $browser->press(    'Save Changes')
                ->waitForLocation( route( 'switch-port@list' ) )
                ->assertSee( "Switch Port updated" );

            $newSp->refresh();

            $this->assertInstanceOf( SwitchPort::class, $newSp );

            $this->assertEquals( "travistest1",     $newSp->name                    );
            $this->assertEquals( 2,                 $newSp->switchid                );
            $this->assertEquals( 1,                 $newSp->type                    );
            $this->assertEquals( true,              $newSp->active                  );
            $this->assertEquals( null,              $newSp->ifIndex                 );
            $this->assertEquals( null,              $newSp->ifName                  );
            $this->assertEquals( null,              $newSp->ifAlias                 );
            $this->assertEquals( null,              $newSp->ifHighSpeed             );
            $this->assertEquals( null,              $newSp->ifMtu                   );
            $this->assertEquals( null,              $newSp->ifPhysAddress           );
            $this->assertEquals( null,              $newSp->ifAdminStatus           );
            $this->assertEquals( null,              $newSp->ifOperStatus            );
            $this->assertEquals( null,              $newSp->ifLastChange            );
            $this->assertEquals( null,              $newSp->lastSnmpPoll            );
            $this->assertEquals( null,              $newSp->lagIfIndex              );
            $this->assertEquals( null,              $newSp->mauType                 );
            $this->assertEquals( null,              $newSp->mauState                );
            $this->assertEquals( null,              $newSp->mauAvailability         );
            $this->assertEquals( null,              $newSp->mauJacktype             );
            $this->assertEquals( null,              $newSp->mauAutoNegSupported     );
            $this->assertEquals( null,              $newSp->mauAutoNegAdminState    );

            $browser->press( "#e2f-list-edit-" . $newSp->id )
                    ->waitForText( "Edit Switch" );

            // test that form is filled with all and the correct object information
            $browser->assertSelected(   'switchid',     2 )
                    ->assertInputValue( 'name',         "travistest1" )
                    ->assertSelected(   'type',         1 )
                    ->assertChecked(    'active' );

            // Fill the form with new value
            $browser->select(   'switchid', 2 )
                    ->type(     'name',     'travistest6' )
                    ->select(   'type',     2 )
                    ->uncheck(  'active' )
                    ->press(    'Save Changes' )
                    ->waitForLocation( route( 'switch-port@list' ) )
                    ->assertSee( "Switch Port updated"  );


            $browser->press( "#e2f-list-edit-" . $newSp->id )
                    ->waitForText( "Edit Switch Port" );

            $newSp->refresh();

            $this->assertInstanceOf( SwitchPort::class, $newSp );

            $this->assertEquals( "travistest6",     $newSp->name                    );
            $this->assertEquals( 2,                 $newSp->switchid                );
            $this->assertEquals( 2,                 $newSp->type                    );
            $this->assertEquals( false,             $newSp->active                  );
            $this->assertEquals( null,              $newSp->ifIndex                 );
            $this->assertEquals( null,              $newSp->ifName                  );
            $this->assertEquals( null,              $newSp->ifAlias                 );
            $this->assertEquals( null,              $newSp->ifHighSpeed             );
            $this->assertEquals( null,              $newSp->ifMtu                   );
            $this->assertEquals( null,              $newSp->ifPhysAddress           );
            $this->assertEquals( null,              $newSp->ifAdminStatus           );
            $this->assertEquals( null,              $newSp->ifOperStatus            );
            $this->assertEquals( null,              $newSp->ifLastChange            );
            $this->assertEquals( null,              $newSp->lastSnmpPoll            );
            $this->assertEquals( null,              $newSp->lagIfIndex              );
            $this->assertEquals( null,              $newSp->mauType                 );
            $this->assertEquals( null,              $newSp->mauState                );
            $this->assertEquals( null,              $newSp->mauAvailability         );
            $this->assertEquals( null,              $newSp->mauJacktype             );
            $this->assertEquals( null,              $newSp->mauAutoNegSupported     );
            $this->assertEquals( null,              $newSp->mauAutoNegAdminState    );


            // test that form is filled with all and the correct object information
            $browser->assertSelected(   'switchid',     2 )
                    ->assertInputValue( 'name',         "travistest6" )
                    ->assertSelected(   'type',         2 )
                    ->assertNotChecked(    'active' );

            // Test the checkbox (checked)
            $browser->check(  'active' )
                ->press(    'Save Changes')
                ->waitForLocation( route( 'switch-port@list' ) )
                ->assertSee( "Switch Port updated" );

            $newSp->refresh();

            $this->assertEquals( true,             $newSp->active );

            $browser->press( "#e2f-list-edit-" . $newSp->id )
                    ->waitForText( "Edit Switch Port" );

            // Test the checkbox (unchecked)
            $browser->uncheck(  'active' )
                    ->press(    'Save Changes')
                    ->waitForLocation( route( 'switch-port@list' ) )
                    ->assertSee( "Switch Port updated" );

            // refresh the object
            $newSp->refresh();

            // check that the attribute is false (unchecked checkbox)
            $this->assertEquals( false,             $newSp->active );

            $browser->press( "#e2f-list-edit-" . $newSp->id )
                    ->waitForText( "Edit Switch Port" );


            // Test the select
            $browser->select(  'type', 3 )
                ->press(    'Save Changes')
                ->waitForLocation( route( 'switch-port@list' ) )
                ->assertSee( "Switch Port updated" );

            $newSp->refresh();

            $this->assertEquals( 3,             $newSp->type );


            $browser->press( "#e2f-list-edit-" . $newSp->id )
                ->waitForText( "Edit Switch Port" );

            // Test the select
            $browser->select(  'type', 4 )
                ->press(    'Save Changes')
                ->waitForLocation( route( 'switch-port@list' ) )
                ->assertSee( "Switch Port updated" );

             $newSp->refresh();

            $this->assertEquals( 4,             $newSp->type );

            /**
             * Test delete Switch port
             */
            $browser->press( "#e2f-list-delete-" . $newSp->id )
                ->waitForText( "Delete Switch Port" )
                ->press( "Delete" )
                ->waitForText( "Switch Port deleted." );
        });
    }

    /**
     * What can be done with the ports that polling a switch finds: change the type of one or several, enable, disable and delete.
     */
    public function testPolledPorts(): void
    {
        [ $first, $second, $third ] = SwitchPort::whereSwitchid( 1 )->whereDoesntHave( 'physicalInterface' )->orderBy( 'id' )->limit( 3 )->get()->all();
        SwitchPort::whereSwitchid( 1 )->update( [ 'type' => SwitchPort::TYPE_UNSET, 'active' => true ] );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $first, $second, $third ): void {
            $url     = '/testing/switch-port/snmp-poll/1';
            $ids     = [ $first->id, $second->id ];
            $others  = fn(): array => SwitchPort::whereSwitchid( 1 )->whereNotIn( 'id', $ids )->orderBy( 'id' )->get( [ 'id', 'type', 'active' ] )->toArray();
            $before  = $others();
            $checked = fn(): int => $browser->script( "return document.querySelectorAll( '.sp-checkbox:checked' ).length;" )[ 0 ];
            $choose  = fn() => $browser->visit( $url )->check( "#switch-port-{$first->id}" )->check( "#switch-port-{$second->id}" );
            $change  = function( callable $action ) use ( $browser ): void {
                $browser->script( 'window.beforeChange = true;' );
                $action();
                $browser->waitUntil( 'window.beforeChange === undefined && document.readyState === "complete"' );
            };

            // the type of one port is saved at once
            $browser->visit( $url )
                ->select( "#port-type-{$first->id}", (string)SwitchPort::TYPE_CORE )
                ->waitFor( "#port-type-state-{$first->id} .fa-check" );
            $this->assertSame( SwitchPort::TYPE_CORE, $first->refresh()->type );

            // choose all, none, and those not chosen
            $total = $browser->check( '#select-all' )->script( "return document.querySelectorAll( '.sp-checkbox' ).length;" )[ 0 ];
            $this->assertSame( $total, $checked() );
            $browser->uncheck( '#select-all' );
            $this->assertSame( 0, $checked() );
            $browser->check( "#switch-port-{$first->id}" )->click( '#checkbox-reverse' );
            $this->assertSame( $total - 1, $checked() );
            $browser->assertNotChecked( "#switch-port-{$first->id}" );

            // nothing happens if none is chosen
            $browser->visit( $url )->click( '#poll-group-inactive' );
            $this->waitForDialog( $browser );
            $browser->assertSeeIn( self::DIALOG, 'You have to select at least 1 port' )
                ->click( self::DIALOG_ACCEPT )
                ->waitUntilMissing( self::DIALOG );
            $this->assertSame( 0, SwitchPort::whereSwitchid( 1 )->whereActive( false )->count() );

            $choose();
            $change( fn() => $browser->select( '#shared-type', (string)SwitchPort::TYPE_PEERING ) );
            $this->assertSame( [ SwitchPort::TYPE_PEERING, SwitchPort::TYPE_PEERING ], SwitchPort::findMany( $ids )->pluck( 'type' )->all() );

            $choose();
            $change( fn() => $browser->click( '#poll-group-inactive' ) );
            $this->assertSame( 0, SwitchPort::whereIn( 'id', $ids )->whereActive( true )->count() );

            $choose();
            $change( fn() => $browser->click( '#poll-group-active' ) );
            $this->assertSame( 2, SwitchPort::whereIn( 'id', $ids )->whereActive( true )->count() );

            $choose();
            $change( fn() => $browser->click( '#poll-group-delete' ) );
            $this->assertCount( 0, SwitchPort::findMany( $ids ) );
            $this->assertSame( $before, $others() );
        } );
    }
}
