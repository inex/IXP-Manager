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

namespace Tests\Http;

use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Markdown;
use IXP\Events\Customer\Note\Edited;
use IXP\Events\Layer2Address\Added;
use IXP\Mail\Alert;
use IXP\Mail\ApiKey\ExpiringSoon as ApiKeyExpiringSoon;
use IXP\Mail\AppPassword\ExpiringSoon as AppPasswordExpiringSoon;
use IXP\Mail\Auth\ForgotPassword;
use IXP\Mail\Auth\ForgotUsername;
use IXP\Mail\Auth\LoginsThrottled;
use IXP\Mail\Auth\PasswordReset;
use IXP\Mail\Auth\TwoFactorLocked;
use IXP\Mail\Customer\BillingDetailsChanged;
use IXP\Mail\Customer\Note\Changed as NoteChanged;
use IXP\Mail\Layer2Address\ChangedMail;
use IXP\Mail\User\UserAddedToCustomer;
use IXP\Mail\User\UserCreated;
use IXP\Mail\Utils\SmtpTest;
use IXP\Models\ApiKey;
use IXP\Models\AppPassword;
use IXP\Models\CompanyBillingDetail;
use IXP\Models\Customer;
use IXP\Models\CustomerNote;
use IXP\Models\CustomerToUser;
use IXP\Models\Layer2Address;
use IXP\Models\PatchPanelPort;
use IXP\Models\VlanInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\Pages\PagesTestCase;

/**
 * Every email that is written in Markdown can be made, and has no Markdown left in it that was not understood.
 */
class EmailsTest extends PagesTestCase
{
    #[Override]
    protected function skin(): ?string
    {
        return $this->providedData()[ 0 ] ?: null;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function skins(): array
    {
        return [ 'default' => [ '' ], 'inex' => [ 'inex' ] ];
    }

    #[DataProvider( 'skins' )]
    public function testEmailsAreFormatted( string $skin ): void
    {
        $wrong = [];
        foreach( [ ...$this->mailables(), ...$this->forms() ] as $name => $html ) {
            foreach( $this->problems( $html ) as $problem ) {
                $wrong[] = "{$name}: {$problem}";
            }
        }

        $this->assertSame( [], $wrong );
    }

    /**
     * Those that are sent as they are.
     *
     * @return array<string, string> name => HTML
     */
    private function mailables(): array
    {
        $user = $this->getCustUser();
        $note = CustomerNote::forceCreate( [ 'customer_id' => 5, 'title' => 'A note', 'note' => 'Some text', 'private' => true ] );
        $old  = new CustomerNote()->forceFill( [ 'customer_id' => 5, 'title' => 'An old note', 'note' => 'Old text', 'private' => false ] );
        $mac  = Layer2Address::create( [ 'vlan_interface_id' => VlanInterface::firstOrFail()->id, 'mac' => '020000000001' ] );
        $c2u  = CustomerToUser::whereUserId( $user->id )->firstOrFail();
        $c2u->extra_attributes = [ 'created_by' => [ 'type' => 'PeeringDB' ] ];

        $mailables = [
            'alert'                   => new Alert( 'Something failed', new \Exception( 'The reason' ) ),
            'API key expiring'        => new ApiKeyExpiringSoon( $user, new Collection( [ new ApiKey()->forceFill( [ 'description' => 'A key', 'expires' => '2026-02-01', 'api_key' => 'abcdefghijklmnop' ] ) ] ) ),
            'app password expiring'   => new AppPasswordExpiringSoon( $user, new Collection( [ new AppPassword()->forceFill( [ 'description' => 'A password', 'expires' => '2026-02-01' ] ) ] ) ),
            'forgot password'         => new ForgotPassword( 'token', $user ),
            'forgot username'         => new ForgotUsername( new Collection( [ $user, $this->getSuperUser() ] ) ),
            'logins throttled'        => new LoginsThrottled,
            'password reset'          => new PasswordReset( $user ),
            'two factor locked'       => new TwoFactorLocked( Customer::findOrFail( 5 ) ),
            'billing details changed' => new BillingDetailsChanged( CompanyBillingDetail::findOrFail( 1 ), Customer::findOrFail( 5 )->companyBillingDetail ),
            'note changed'            => new NoteChanged( new Edited( $old, $note, $this->getSuperUser() ) ),
            'MAC address changed'     => new ChangedMail( new Added( $mac, $this->getSuperUser() ) ),
            'user added to customer'  => new UserAddedToCustomer( $c2u ),
            'user created'            => new UserCreated( $user ),
            'user created, again'     => new UserCreated( $user, true ),
            'SMTP test'               => new SmtpTest,
        ];

        // (one that cannot be made should not hide what is wrong with the others)
        return array_map( function( $mailable ): string {
            try {
                return $mailable->render();
            } catch( \Throwable $e ) {
                return '{{ ' . e( $e->getMessage() );
            }
        }, $mailables );
    }

    /**
     * Those that are first shown in a form, where they can be changed.
     *
     * @return array<string, string> name => HTML
     */
    private function forms(): array
    {
        // a duplex port with everything that there is to say about it
        $port = PatchPanelPort::findOrFail( 2 );
        $port->update( [ 'notes' => 'Some notes', 'description' => 'A description', 'connected_at' => '2026-01-01', 'cease_requested_at' => '2026-01-02', 'switch_port_id' => 1 ] );
        $port->patchPanel->update( [ 'location_notes' => 'At the back' ] );
        PatchPanelPort::where( 'patch_panel_id', $port->patch_panel_id )->where( 'id', '!=', $port->id )->firstOrFail()->update( [ 'duplex_master_id' => $port->id ] );
        config()->set( 'auth.peeringdb.enabled', true );

        $this->actingAs( $this->getSuperUser() );
        $pages = [ 'welcome to a customer' => (string)$this->get( route( 'customer@welcome-email', 5 ) )->assertOk()->getContent() ];
        foreach( PatchPanelPort::$EMAIL_CLASSES as $type => $class ) {
            $pages[ 'patch panel port, ' . class_basename( $class ) ] = (string)$this->get( route( 'patch-panel-port-email@form', [ 'ppp' => $port, 'type' => $type ] ) )->assertOk()->getContent();
        }

        $this->actingAs( $this->getCustAdminUser() );
        $pages[ 'peering request' ] = $this->post( route( 'peering-manager@form-email-frag' ), [ 'peerid' => 2, 'form' => 'email' ] )->assertOk()->json( 'htmlFrag' );

        return array_map( function( string $page ): string {
            $text = (string)HTMLDocument::createFromString( $page, LIBXML_NOERROR )->querySelector( 'textarea' )?->textContent;
            $this->assertNotSame( '', trim( $text ) );

            return app( Markdown::class )->render( 'mail::message', [ 'slot' => $text ] )->toHtml();
        }, $pages );
    }

    /**
     * @return list<string>
     */
    private function problems( string $html ): array
    {
        $body     = HTMLDocument::createFromString( $html, LIBXML_NOERROR )->body;
        $problems = [];

        // text that is indented by four spaces is shown as code: all of ours has labels, such as "Port:", or is for a router
        foreach( $body->querySelectorAll( 'pre' ) as $code ) {
            if( !preg_match( '/^(no .*|.*:.*)$/m', strtok( trim( $code->textContent ), "\n" ) ?: '' ) ) {
                $problems[] = 'not meant as code: ' . mb_substr( trim( $code->textContent ), 0, 60 );
            }
        }

        foreach( explode( "\n", $body->textContent ) as $line ) {
            if( preg_match( '/\*\*|`|\]\(|(^|\s)\*\w|[\w.)]\*(\s|$)|^\s*#+\s|@(if|else|endif|foreach|endforeach|isset|endisset|php)\b|\{\{|&\w+;/', $line ) ) {
                $problems[] = 'not understood: ' . trim( $line );
            }
        }

        return $problems;
    }
}
