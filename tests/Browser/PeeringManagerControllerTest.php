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


use IXP\Models\{
    Aggregators\CustomerAggregator,
    Customer,
    PeeringManager,
    User,
    Vlan
};

use Laravel\Dusk\Browser;

use Tests\DuskTestCase;

/**
 * Test peering manager Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class PeeringManagerControllerTest extends DuskTestCase
{
    /**
     * Test peering manager, save notes, mark email as sent, mark peering accepted/rejected
     *
     * @return void
     *
     * @throws \Throwable
     */
    public function testPeeringManager(): void
    {
        $this->browse( function( Browser $browser ) {

            $browser->resize( 1600, 1400 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'hecustadmin' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );


            $browser->visit( "/peering-manager" )
                ->waitForText( 'Potential Peers' );

            $user = User::whereUsername( 'hecustadmin' )->get()->first();

            /** @var Customer $cust */
            $cust = $user->customer;

            $peers = CustomerAggregator::getPeeringManagerArrayByType(
                $cust,
                Vlan::peeringManager()->orderBy( 'number' )->get(),
                [ 4, 6 ]
            );

            foreach( $peers[ "potential" ] as $as => $p ) {
                if( $p ) {
                    $c = $peers[ "custs" ][ $as ];
                    break;
                }
            }

            // Check data in DB
            $this->assertEquals(
                null,
                PeeringManager::where( 'custid', $cust->id )
                    ->where( 'peerid', $c[ "id" ] )
                    ->get()->first()
            );

            $browser->click( "#peering-notes-icon-" . $c[ "id" ] );
            $browser->whenAvailable( '#modal-peering-request', function( $modal ) use ( $c ) {
                    $modal->waitForText('Peering Notes for ' . $c[ "name" ])
                        ->type( '#peering-manager-notes', 'note' )
                        ->click( '#modal-peering-notes-save' );
            } );

            // this line is for Laravel Dusk only - model close not works without it
            $browser->driver->executeScript("$('#modal-peering-request').removeClass('show').css({display:'none'});$('body').removeClass('modal-open');$('.modal-backdrop').remove();");

            $browser->waitForText( 'Peering notes updated for ' . $c[ "name" ])
                ->press( 'Close' );

            // the following line is for Laravel Dusk only - model close not works without it
            $browser->driver->executeScript("$('.bootbox').removeClass('show').css({display:'none'});$('.modal-backdrop').remove();");

            // the following lines is for Laravel Dusk only - model reopen not works after manual close
            $browser->visit( '/dashboard' )
                ->press( "#peering-manager-a" )
                ->waitForText( 'Potential Peers' );

            // Check value in DB
            /** @var $pm PeeringManager */
            $this->assertInstanceOf(
                PeeringManager::class,
                $pm = PeeringManager::where( 'custid', $cust->id )
                    ->where( 'peerid', $c[ "id" ] )
                    ->get()->first()
            );

            /** Test peering request */
            $browser->click( "#peering-request-" . $c[ "id" ] );

            $browser->whenAvailable( '#modal-peering-request', function( $modal ) use ( $c ) {
                $modal->waitForText( "Send Peering Request by Email" )
                    ->click( '#modal-peering-request-marksent' );
            } );

            // this line is for Laravel Dusk only - model close not works without it
            $browser->driver->executeScript("$('#modal-peering-request').removeClass('show').css({display:'none'});$('body').removeClass('modal-open');$('.modal-backdrop').remove();");

            $browser->waitForText( "Peering request marked as sent in your Peering Manager." )
                ->press( "Close" );
            // the following line is for Laravel Dusk only - model close not works without it
            $browser->driver->executeScript("$('.bootbox').removeClass('show').css({display:'none'});$('.modal-backdrop').remove();");

            // Check value in DB
            $pm->refresh();

            $this->assertEquals( 1, $pm->emails_sent );

//            $this->sendEmail( $browser, $pm, $c, $user, true, 1);
//            $this->sendEmail( $browser, $pm, $c, $user, false, 2);

            // Test Mark Peering

            $this->markPeering( $browser, $pm, $c, "peered" );
            $this->markPeering( $browser, $pm, $c, "rejected" );
        } );
    }

    /**
     * Test the peering manager request send to me function or send to the customer
     *
     * @param Browser $browser
     * @param PeeringManager $pm
     * @param array $c
     * @param User $user
     * @param bool $sentToMe
     * @param int $nbSent
     *
     * @return void
     *
     * @throws
     */
    public function sendEmail( Browser $browser, PeeringManager $pm, array $c, User $user, bool $sentToMe, int $nbSent ): void
    {
        // Test Send email to me
        $browser->click( "#peering-request-" . $c[ "id" ] )
            ->waitForText( "Are you sure you want to send a peering request to this member? You already sent one today." )
            ->press( 'OK' )
            ->waitForText( "Send Peering Request by Email" )
            ->click( $sentToMe ? '#modal-peering-request-sendtome' : '#modal-peering-request-send' )
            ->waitForText( "Success" )
            ->assertSee( $sentToMe ? "Peering request sample sent to your own email address (" . $user->getEmail() . ")." : "Peering request sent to" )
            ->press( "Close" )
            ->waitUntilMissing( ".modal-backdrop" );

        // Check value in DB
        $pm->refresh();

        $this->assertEquals( $nbSent, $pm->emails_sent );
    }

    /**
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function markPeering( Browser $browser, PeeringManager $pm, array $c, string $status ): void
    {
        $this->assertEquals( false, $status === "peered" ? $pm->peered : $pm->rejected );

        $browser->press( "#dropdown-mark-peering-" . $c[ "id" ] )
            ->press( $status === "peered" ? "#mark-peered-" . $c[ "id" ] : "#mark-rejected-" . $c[ "id" ] )
            ->waitForLocation( '/peering-manager' )
            ->assertSee( $status === "peered" ? 'Peered flag set for ' . $c[ "name" ] : 'Ignored / rejected flag set for ' . $c[ "name" ] );

        // Check value in DB
        $pm->refresh();
        $this->assertEquals( true, $status === "peered" ? $pm->peered : $pm->rejected );

        $browser->press( $status === "peered" ? "#peering-peers-li" : "#peering-rejected-li" )
            ->waitForText( $c[ "name" ] )
            ->waitFor( "#dropdown-mark-peering-" . $c[ "id" ] )
            ->press( "#dropdown-mark-peering-" . $c[ "id" ] )
            ->press( $status === "peered" ? "#mark-peered-" . $c[ "id" ] : "#mark-rejected-" . $c[ "id" ] )
            ->waitForLocation( '/peering-manager' )
            ->assertSee( $status == "peered" ? 'Peered flag cleared for ' . $c[ "name" ] : 'Ignored / rejected flag cleared for ' . $c[ "name" ] );

        // Check value in DB
        $pm->refresh();

        $this->assertEquals( false, $status === "peered" ? $pm->peered : $pm->rejected );
    }

    /**
     * Send a peering request to a member, and first to oneself.
     */
    public function testSendPeeringRequest(): void
    {
        $this->browseAs( 'hecustadmin', function( Browser $browser ): void {
            $dialog  = '#modal-peering-request';
            $browser->visit( '/peering-manager' )->waitFor( '.peering-request' );
            $peer    = (int)$browser->attribute( '.peering-request', 'data-object-id' );
            $sent    = fn(): ?int => PeeringManager::wherePeerid( $peer )->first()?->emails_sent;
            $name    = Customer::findOrFail( $peer )->name;
            $open    = function() use ( $browser, $peer ): void {
                $browser->waitFor( "#peering-request-{$peer}" )->click( "#peering-request-{$peer}" );
            };
            $success = function( string $message ) use ( $browser, $dialog ): void {
                $browser->waitForTextIn( self::DIALOG, $message );
                $this->waitForDialog( $browser );
                $browser->click( self::DIALOG_ACCEPT )
                    ->waitUntilMissing( self::DIALOG )
                    ->waitUntilMissing( $dialog );
            };

            // mistakes are shown beside each field
            $open();
            $this->waitForModal( $browser, $dialog );
            $browser->waitFor( "{$dialog} #to" )
                ->assertSeeIn( '#peering-modal-label', 'Send Peering Request by Email' )
                ->clear( '#subject' )
                ->type( '#cc', 'not-an-address' )
                ->click( '#modal-peering-request-sendtome' )
                ->waitFor( "{$dialog} .invalid-feedback" );
            $this->assertNull( $sent() );

            $browser->type( '#subject', 'Peering?' )
                ->clear( '#cc' )
                ->click( '#modal-peering-request-sendtome' );
            $success( 'Peering request sample sent to your own email address' );
            $this->assertNull( $sent() );

            $open();
            $this->waitForModal( $browser, $dialog );
            $browser->waitFor( "{$dialog} #to" )
                ->click( '.tab-link-preview-note' )
                ->waitForTextIn( "{$dialog} .well-preview", 'HEAnet' )
                ->click( '#modal-peering-request-send' );
            $success( "Peering request sent to {$name} Peering Team." );
            $this->assertSame( 1, $sent() );

            // asks before sending another so soon
            $open();
            $this->waitForDialog( $browser );
            $browser->assertSeeIn( self::DIALOG, 'You already sent one today' )
                ->click( self::DIALOG_CANCEL )
                ->waitUntilMissing( self::DIALOG )
                ->assertMissing( $dialog );

            $open();
            $this->waitForDialog( $browser );
            $browser->click( self::DIALOG_ACCEPT );
            $this->waitForModal( $browser, $dialog );
            $browser->waitFor( "{$dialog} #to" )
                ->click( '#modal-peering-request-send' );
            $success( "Peering request sent to {$name} Peering Team." );
            $this->assertSame( 2, $sent() );
        }, [ '422' ] );
    }
}
