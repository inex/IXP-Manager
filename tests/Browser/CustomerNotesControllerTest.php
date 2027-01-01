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

namespace Tests\Browser;

use Illuminate\Support\Carbon;
use IXP\Models\{
    Customer,
    CustomerNote,
    User
};

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Trait\FillsForms;

/**
 * Test everything that can be done with customer notes: on the notes tab of the customer overview page and of
 * the customer's own dashboard, and on the page of unread notes.
 */
class CustomerNotesControllerTest extends DuskTestCase
{
    use FillsForms;

    private const int CUSTOMER_ID = 5;

    private const string TITLE = 'Q&A: "rack 2" <b>it\'s</b>';
    private const string NOTE  = "Some **bold** text & <script>alert( 1 )</script>\n\n* a list\n\n> a quote";

    /**
     * What is typed is what is saved, however often the note is edited, and shown without running any HTML in it.
     */
    public function testAddEditAndDelete(): void
    {
        $other = $this->note( 2, 'Note of another customer' );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $other ): void {
            $others = $this->rows( CustomerNote::class );

            // the first note
            $this->visitNotes( $browser );
            $browser->assertSee( 'There are no notes for this customer.' )
                ->click( '#co-notes-add-link' );
            $this->waitForModal( $browser, '#co-notes-dialog' );
            $this->assertFormShows( $browser, [ 'title' => '', 'note' => '', 'public' => false ] );

            // both the title and text are needed
            $this->submitRefused( $browser, 'A title for the note is required.' );
            $browser->type( 'title', self::TITLE );
            $this->submitRefused( $browser, 'A body for the note is required.' );
            $this->assertSame( $others, $this->rows( CustomerNote::class ) );

            $browser->assertMissing( '#co-notes-warning' )
                ->check( 'public' )->assertVisible( '#co-notes-warning' )
                ->uncheck( 'public' )->assertMissing( '#co-notes-warning' );
            $this->fillForm( $browser, [ 'title' => self::TITLE, 'note' => self::NOTE ] );
            $browser->click( '.tab-link-preview-note' )
                ->waitForTextIn( '#co-notes-fpreview strong', 'bold' )
                ->assertSeeIn( '#co-notes-fpreview blockquote', 'a quote' );
            $this->submit( $browser );

            $note  = CustomerNote::orderByDesc( 'id' )->firstOrFail();
            $saved = [ 'customer_id' => self::CUSTOMER_ID, 'title' => self::TITLE, 'note' => self::NOTE, 'private' => true ];
            $this->assertRowMatches( $saved, $note );
            $browser->assertSeeIn( "#co-notes-table-row-title-{$note->id}", self::TITLE )
                ->assertDontSeeIn( "#co-notes-table-row-title-{$note->id}", 'NEW' ) // not to its author
                ->assertSeeIn( "#co-notes-table-row-public-{$note->id}", 'PRIVATE' );

            // view it
            $browser->click( "#co-notes-table-row-{$note->id} .btn-view-note" );
            $this->waitForModal( $browser, '#co-notes-view-dialog' );
            $browser->assertSeeIn( '#co-notes-view-dialog-title', self::TITLE )
                ->assertSeeIn( '#co-notes-view-dialog-note strong', 'bold' )
                ->assertSeeIn( '#co-notes-view-dialog-note li', 'a list' )
                ->assertSeeIn( '#co-notes-view-dialog-note blockquote', 'a quote' )
                ->assertSeeIn( '#co-notes-view-dialog-date', $note->created_at->format( 'Y-m-d H:i:s' ) );

            // save it without changes
            $row = $this->rowWithoutTimestamp( $note );
            $this->visitNotes( $browser );
            $this->openToEdit( $browser, $note );
            $this->assertFormShows( $browser, [ 'title' => self::TITLE, 'note' => self::NOTE, 'public' => false ] );
            $this->submit( $browser );
            $this->assertSame( $row, $this->rowWithoutTimestamp( $note->refresh() ) );

            // change everything
            $changed = [ 'title' => 'New & improved', 'note' => 'Text with "quotes" & 1 < 2' ];
            $this->openToEdit( $browser, $note );
            $this->fillForm( $browser, [ ...$changed, 'public' => true ] );
            $browser->assertVisible( '#co-notes-warning' );
            $this->submit( $browser );
            $this->assertRowMatches( [ ...$saved, ...$changed, 'private' => false ], $note );
            $browser->assertSeeIn( "#co-notes-table-row-public-{$note->id}", 'PUBLIC' );

            // only change the checkbox
            $this->openToEdit( $browser, $note );
            $this->assertFormShows( $browser, [ ...$changed, 'public' => true ] );
            $browser->assertVisible( '#co-notes-warning' )
                ->uncheck( 'public' );
            $this->submit( $browser );
            $this->assertRowMatches( [ ...$saved, ...$changed, 'private' => true ], $note );

            // a cancelled edit is not saved, nor left in the form for the next new note
            $row = $note->getAttributes();
            $this->openToEdit( $browser, $note );
            $this->fillForm( $browser, [ 'title' => 'Cancelled', 'public' => true ] );
            $browser->click( '#co-notes-dialog .modal-footer .btn-secondary' )
                ->waitUntilMissing( '#co-notes-dialog' )
                ->click( '#btn-create-note' );
            $this->waitForModal( $browser, '#co-notes-dialog' );
            $this->assertFormShows( $browser, [ 'title' => '', 'note' => '', 'public' => false ] );
            $this->fillForm( $browser, [ 'title' => 'Second', 'note' => 'Another', 'public' => true ] );
            $this->submit( $browser );
            $this->assertSame( $row, $note->refresh()->getAttributes() );
            $second = CustomerNote::orderByDesc( 'id' )->firstOrFail();
            $this->assertRowMatches( [ 'customer_id' => self::CUSTOMER_ID, 'title' => 'Second', 'note' => 'Another', 'private' => false ], $second );

            // delete the first one
            $browser->click( "#co-notes-table-row-{$note->id} [data-ixp-title='Delete Note']" );
            $this->waitForDialog( $browser );
            $browser->press( 'Close' )
                ->waitUntilMissing( self::DIALOG );
            $this->assertTrue( $note->exists() );
            $browser->click( "#co-notes-table-row-{$note->id} [data-ixp-title='Delete Note']" );
            $this->waitForDialog( $browser );
            $browser->press( 'Delete' )
                ->waitUntilMissing( "#co-notes-table-row-{$note->id}" )
                ->waitFor( "#co-notes-table-row-{$second->id}" );
            $this->assertSame( [ $other->id, $second->id ], CustomerNote::orderBy( 'id' )->pluck( 'id' )->all() );
            $this->assertSame( $others, $this->rows( CustomerNote::class, $second->id ) );
        } );
    }

    /**
     * A note that could not be saved can be corrected and saved again.
     */
    public function testRefusedNoteCanBeCorrected(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $this->visitNotes( $browser );
            $browser->click( '#btn-create-note' );
            $this->waitForModal( $browser, '#co-notes-dialog' );
            $this->fillForm( $browser, [ 'title' => str_repeat( 'a', 256 ), 'note' => 'A note' ] );
            $this->submitRefused( $browser, 'Could not save your note. The title must not be greater than 255 characters.' );
            $this->assertSame( 0, CustomerNote::count() );

            $this->fillForm( $browser, [ 'title' => str_repeat( 'a', 255 ) ] );
            $this->submit( $browser );
            $this->assertRowMatches( [ 'title' => str_repeat( 'a', 255 ), 'note' => 'A note' ], CustomerNote::firstOrFail() );
        }, [ 'customer-note/create' ] );
    }

    public function testWatch(): void
    {
        $note = $this->note( self::CUSTOMER_ID, 'Watched' );
        $this->note( self::CUSTOMER_ID, 'Not watched' );

        $this->browseAs( 'travis', function( Browser $browser ) use ( $note ): void {
            foreach( [
                [ '#co-cust-notify-' . self::CUSTOMER_ID, 'customer_watching', self::CUSTOMER_ID, 'Watch All', 'Unwatch All' ],
                [ "#co-notes-table-row-{$note->id} .btn-watch", 'note_watching', $note->id, 'Watch', 'Unwatch' ],
            ] as [ $button, $preference, $id, $watch, $unwatch ] ) {
                $this->visitNotes( $browser );
                $browser->assertSeeIn( $button, $watch )
                    ->click( $button )
                    ->waitForTextIn( $button, $unwatch );
                $this->assertSame( [ $id ], array_keys( $this->preferences( 'travis' )[ $preference ] ) );

                $this->visitNotes( $browser );
                $browser->assertSeeIn( $button, $unwatch )
                    ->click( $button )
                    ->waitUntilMissingText( $unwatch );
                $browser->assertSeeIn( $button, $watch );
                $this->assertSame( [], $this->preferences( 'travis' )[ $preference ] );
            }
        } );
    }

    /**
     * Notes are unread until the customer's notes tab is opened, or all of them are marked as read.
     */
    public function testUnreadNotes(): void
    {
        $this->note( 2, 'One' );
        $this->note( self::CUSTOMER_ID, 'Two' );
        $updated = $this->note( self::CUSTOMER_ID, 'Three' );
        $updated->created_at = Carbon::now()->subDays( 2 );
        $updated->save();

        $this->browseAs( 'travis', function( Browser $browser ) use ( $updated ): void {
            $names = Customer::whereIn( 'id', [ 2, self::CUSTOMER_ID ] )->pluck( 'name', 'id' );

            $browser->visit( route( 'customerNotes@unreadNotes' ) )
                ->assertSeeIn( '#list-table-notes', $names[ 2 ] )
                ->assertPresent( '#list-table-notes.dataTable' )
                ->clickLink( $names[ self::CUSTOMER_ID ] )
                ->waitForLocation( route( 'customer@overview', [ 'cust' => self::CUSTOMER_ID, 'tab' => 'notes' ] ) )
                ->assertVisible( '#co-notes-table' )
                ->assertSee( 'NEW' )
                ->assertSeeIn( "#co-notes-table-row-title-{$updated->id}", 'UPDATED' );
            $browser->waitUsing( 5, 100, fn(): bool => isset( $this->preferences( 'travis' )[ 'last_read' ][ self::CUSTOMER_ID ] ) );

            $browser->visit( route( 'customerNotes@unreadNotes' ) )
                ->assertSeeIn( '#list-table-notes', $names[ 2 ] )
                ->assertDontSeeIn( '#list-table-notes', $names[ self::CUSTOMER_ID ] );

            // the badge on the tab goes when it is opened
            $browser->visit( route( 'customer@overview', 2 ) )
                ->assertSeeIn( '#notes-unread-indicator', '1' )
                ->click( '#tab-notes' )
                ->waitUntilMissing( '#notes-unread-indicator' )
                ->waitUsing( 5, 100, fn(): bool => isset( $this->preferences( 'travis' )[ 'last_read' ][ 2 ] ) );
            $browser->visit( route( 'customer@overview', 2 ) )
                ->assertMissing( '#notes-unread-indicator' );

            $browser->visit( route( 'customerNotes@unreadNotes' ) )
                ->assertSee( 'There are no notes for any customers that you have not seen.' )
                ->assertDontSee( 'Mark All As Read' );

            // new notes of two customers
            foreach( [ 2, self::CUSTOMER_ID ] as $id ) {
                $new             = $this->note( $id, 'New' );
                $new->updated_at = Carbon::now()->addSeconds( 2 );
                $new->save();
            }
            $browser->pause( 3000 )
                ->visit( route( 'customerNotes@unreadNotes' ) )
                ->assertSeeIn( '#list-table-notes', $names[ 2 ] )
                ->assertSeeIn( '#list-table-notes', $names[ self::CUSTOMER_ID ] )
                ->press( 'Mark All As Read' )
                ->waitForText( 'All notes have been marked as read.' )
                ->assertPathIs( '/admin/customer-note/unread-notes' )
                ->assertSee( 'There are no notes for any customers that you have not seen.' );
            $this->assertArrayHasKey( 'read_upto', $this->preferences( 'travis' ) );
            $this->assertArrayNotHasKey( 'last_read', $this->preferences( 'travis' ) );
        } );
    }

    /**
     * Customers can read the notes that were made visible to them, and nothing else.
     */
    public function testCustomerDashboard(): void
    {
        $private = $this->note( self::CUSTOMER_ID, 'Private title' );

        $this->browseAs( 'imcustadmin', function( Browser $browser ) use ( $private ): void {
            $browser->visit( '/dashboard' )
                ->assertMissing( '#tab-notes' )
                ->assertSourceMissing( 'Create one...' ); // the tab can still be opened by its URL

            $public = $this->note( self::CUSTOMER_ID, self::TITLE, private: false );
            $browser->visit( '/dashboard' )
                ->assertSeeIn( '#notes-unread-indicator', '1' )
                ->click( '#tab-notes' )
                ->waitFor( '#co-notes-table' )
                ->waitUntilMissing( '#notes-unread-indicator' )
                ->assertSeeIn( "#co-notes-table-row-title-{$public->id}", self::TITLE )
                ->assertMissing( "#co-notes-table-row-{$private->id}" )
                ->assertMissing( '#btn-create-note' )
                ->assertMissing( '.btn-edit-note' )
                ->assertMissing( '[data-ixp-title="Delete Note"]' )
                ->assertMissing( '.btn-watch' )
                ->waitUsing( 5, 100, fn(): bool => isset( $this->preferences( 'imcustadmin' )[ 'last_read' ][ self::CUSTOMER_ID ] ) );

            $browser->click( "#co-notes-table-row-{$public->id} .btn-view-note" );
            $this->waitForModal( $browser, '#co-notes-view-dialog' );
            $browser->assertSeeIn( '#co-notes-view-dialog-title', self::TITLE )
                ->assertSeeIn( '#co-notes-view-dialog-note strong', 'bold' );

            // opening the tab by its URL also marks the notes as read
            User::whereUsername( 'imcustadmin' )->firstOrFail()->forceFill( [ 'prefs' => [] ] )->save();
            $browser->visit( '/dashboard/notes' )
                ->assertVisible( '#co-notes-table' )
                ->waitUsing( 5, 100, fn(): bool => isset( $this->preferences( 'imcustadmin' )[ 'last_read' ][ self::CUSTOMER_ID ] ) );
        } );
    }

    private function note( int $customerId, string $title, bool $private = true ): CustomerNote
    {
        $note              = new CustomerNote;
        $note->customer_id = $customerId;
        $note->title       = $title;
        $note->note        = self::NOTE;
        $note->private     = $private;
        $note->save();

        return $note;
    }

    private function visitNotes( Browser $browser ): void
    {
        $browser->visit( route( 'customer@overview', [ 'cust' => self::CUSTOMER_ID, 'tab' => 'notes' ] ) )
            ->waitFor( '#notes.show' );
    }

    private function openToEdit( Browser $browser, CustomerNote $note ): void
    {
        $browser->click( "#co-notes-table-row-{$note->id} .btn-edit-note" );
        $this->waitForModal( $browser, '#co-notes-dialog' );
    }

    /**
     * Submit the form. The page is loaded again once the note is saved.
     */
    private function submit( Browser $browser ): void
    {
        $browser->waitForReload( fn( Browser $browser ) => $browser->click( '#co-notes-fadd' ) )
            ->waitFor( '#notes.show' )
            ->assertMissing( '#co-notes-dialog' );
    }

    private function submitRefused( Browser $browser, string $message ): void
    {
        $browser->click( '#co-notes-fadd' );
        $this->waitForDialog( $browser );
        $browser->assertSeeIn( self::DIALOG, $message )
            ->click( self::DIALOG . ' .btn-primary' )
            ->waitUntilMissing( self::DIALOG );
    }

    /**
     * @return array<string, mixed>
     */
    private function preferences( string $username ): array
    {
        return User::whereUsername( $username )->firstOrFail()->prefs[ 'notes' ] ?? [];
    }

    /**
     * A note can be added with the keyboard only.
     */
    public function testTitleHasTheFocusAndEnterSaves(): void
    {
        $this->browseAs( 'travis', function( Browser $browser ): void {
            $this->visitNotes( $browser );
            $browser->click( '#co-notes-add-link' );
            $this->waitForModal( $browser, '#co-notes-dialog' );
            $browser->waitUntil( "document.activeElement.id === 'co-notes-ftitle'" )
                ->type( 'note', self::NOTE )
                ->type( 'title', self::TITLE )
                ->waitForReload( fn( Browser $browser ) => $browser->keys( '#co-notes-ftitle', '{enter}' ) );

            $this->assertRowMatches( [ 'customer_id' => self::CUSTOMER_ID, 'title' => self::TITLE, 'note' => self::NOTE ], CustomerNote::orderByDesc( 'id' )->firstOrFail() );
        } );
    }
}
