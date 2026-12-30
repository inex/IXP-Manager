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

namespace Tests\Http\Controllers\Customer;

use IXP\Models\{
    CustomerNote,
    User
};

use Tests\TestCase;

/**
 * Test who can read and change customer notes, and that only valid notes are saved.
 *
 * What a user sees and does in the browser is tested in Tests\Browser\CustomerNotesControllerTest.
 */
class CustomerNotesControllerTest extends TestCase
{
    /**
     * Marking all notes as read must need a POST request, which needs a CSRF token. Otherwise, a link on any
     * other website could make a logged in superuser miss new notes.
     */
    public function testReadAllIsRefusedForGetRequests(): void
    {
        $user = $this->getSuperUser();

        $this->actingAs( $user )->get( '/admin/customer-note/read-all' )->assertMethodNotAllowed();
        $this->assertArrayNotHasKey( 'read_upto', $user->refresh()->prefs[ 'notes' ] ?? [] );

        $this->actingAs( $user )->post( route( 'customerNotes@readAll' ) )
            ->assertRedirect( route( 'customerNotes@unreadNotes' ) );
        $this->assertArrayHasKey( 'read_upto', $user->refresh()->prefs[ 'notes' ] );
    }

    public function testInvalidNotesAreRefused(): void
    {
        $note    = $this->note( private: true );
        $before  = $note->refresh()->getAttributes();
        $invalid = [
            'title' => [ 'note' => 'A note' ],
            'note'  => [ 'title' => 'A title' ],
        ];

        foreach( [ ...$invalid, 'title too long' => [ 'title' => str_repeat( 'a', 256 ), 'note' => 'A note' ] ] as $field => $data ) {
            $field = strtok( $field, ' ' );
            $this->actingAs( $this->getSuperUser() )
                ->postJson( route( 'customer-notes@create', 5 ), $data )
                ->assertUnprocessable()->assertJsonValidationErrors( $field );
            $this->actingAs( $this->getSuperUser() )
                ->putJson( route( 'customer-notes@update', $note ), $data )
                ->assertUnprocessable()->assertJsonValidationErrors( $field );
        }

        $this->assertSame( $before, $note->refresh()->getAttributes() );
        $this->assertSame( 1, CustomerNote::count() );
    }

    /**
     * Markdown quotes are shown as quotes. Allowing them must not allow any unsafe attributes or content in them.
     */
    public function testQuotesAreShownSafely(): void
    {
        $note       = $this->note( private: true );
        $note->note = '> A **quote**';
        $note->save();

        $html = $this->actingAs( $this->getSuperUser() )
            ->getJson( route( 'customer-notes@get', $note ) )
            ->assertOk()->json( 'note.note_parsedown' );
        $this->assertMatchesRegularExpression( '#^<blockquote>\s*<p>A <strong>quote</strong></p>\s*</blockquote>$#', trim( $html ) );

        $this->assertSame( '<blockquote>Text</blockquote>', trim( clean(
            '<blockquote onclick="alert(1)" style="position:fixed" cite="javascript:alert(1)">Text<script>alert(1)</script></blockquote>'
        ) ) );
    }

    public function testCustomersCanOnlyReadTheirPublicNotes(): void
    {
        $public  = $this->note( private: false );
        $private = $this->note( private: true );

        foreach( [ $this->getCustUser( 'imcustuser' ), $this->getCustAdminUser( 'imcustadmin' ) ] as $user ) {
            $this->actingAs( $user )->getJson( route( 'customer-notes@get', $public ) )
                ->assertOk()->assertJsonPath( 'note.title', $public->title );
            $this->actingAs( $user )->getJson( route( 'customer-notes@get', $private ) )->assertForbidden();
            $this->assertCannotChangeNotes( $user, $public );
        }

        $other = $this->getCustUser( 'hecustuser' );
        $this->actingAs( $other )->getJson( route( 'customer-notes@get', $public ) )->assertForbidden();
        $this->assertCannotChangeNotes( $other, $public );
    }

    private function assertCannotChangeNotes( User $user, CustomerNote $note ): void
    {
        $before = CustomerNote::orderBy( 'id' )->get()->toArray();
        $data   = [ 'title' => 'Changed', 'note' => 'Changed' ];

        $this->actingAs( $user )->postJson( route( 'customer-notes@create', $note->customer_id ), $data )->assertForbidden();
        $this->actingAs( $user )->putJson( route( 'customer-notes@update', $note ), $data )->assertForbidden();
        $this->actingAs( $user )->deleteJson( route( 'customer-notes@delete', $note ) )->assertForbidden();
        $this->actingAs( $user )->postJson( route( 'customer-notes@notify-toggle-note', $note ) )->assertForbidden();

        $this->assertSame( $before, CustomerNote::orderBy( 'id' )->get()->toArray() );
    }

    private function note( bool $private ): CustomerNote
    {
        $note              = new CustomerNote;
        $note->customer_id = 5;
        $note->title       = $private ? 'Private title' : 'Public title';
        $note->note        = 'A note';
        $note->private     = $private;
        $note->save();

        return $note;
    }
}
