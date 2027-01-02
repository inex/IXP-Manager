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

use Illuminate\Support\Facades\DB;
use IXP\Models\Customer;
use IXP\Models\SwitchPort;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Http\Pages\PagesTestCase;

/**
 * Pages escape their data: every page again, with characters that need escaping in every free text field.
 *
 * Generated configuration is not HTML and is not escaped, so it is left out.
 */
class EscapedPagesTest extends PagesTestCase
{
    /**
     * Added to the end of each field.
     */
    private const string MARKER = '<x-raw>"&\'';

    /**
     * Free text fields: those that a user can enter anything in.
     */
    private const array FIELDS = [
        'api_keys'                      => [ 'description' ],
        'app_passwords'                 => [ 'description' ],
        'cabinet'                       => [ 'name', 'colocation', 'type', 'notes' ],
        'company_billing_detail'        => [ 'billingContactName', 'billingAddress1', 'billingAddress2', 'billingAddress3', 'billingTownCity', 'billingPostcode', 'purchaseOrderNumber', 'vatNumber', 'notes' ],
        'company_registration_detail'   => [ 'registeredName', 'companyNumber', 'jurisdiction', 'address1', 'address2', 'address3', 'townCity', 'postcode', 'notes' ],
        'console_server'                => [ 'name', 'hostname', 'model', 'serialNumber', 'notes' ],
        'consoleserverconnection'       => [ 'description', 'port', 'notes' ],
        'contact'                       => [ 'name', 'position', 'notes' ],
        'contact_group'                 => [ 'name', 'description' ],
        'corebundles'                   => [ 'description', 'graph_title' ],
        'cust'                          => [ 'name', 'abbreviatedName', 'nochours', 'peeringmacro' ],
        'cust_notes'                    => [ 'title', 'note' ],
        'cust_tag'                      => [ 'display_as', 'description' ],
        'custkit'                       => [ 'name', 'descr' ],
        'docstore_customer_directories' => [ 'name', 'description' ],
        'docstore_customer_files'       => [ 'name', 'description' ],
        'docstore_directories'          => [ 'name', 'description' ],
        'docstore_files'                => [ 'name', 'description' ],
        'infrastructure'                => [ 'name', 'shortname', 'notes' ],
        'irrdbconfig'                   => [ 'notes' ],
        'location'                      => [ 'name', 'shortname', 'tag', 'address', 'city', 'notes' ],
        'patch_panel'                   => [ 'name', 'colo_reference', 'location_notes' ],
        'patch_panel_port'              => [ 'notes', 'colo_circuit_ref', 'ticket_ref', 'private_notes', 'description', 'colo_billing_ref' ],
        'patch_panel_port_file'         => [ 'name' ],
        'patch_panel_port_history'      => [ 'notes', 'customer', 'switchport', 'colo_circuit_ref', 'ticket_ref', 'private_notes', 'description', 'colo_billing_ref' ],
        'patch_panel_port_history_file' => [ 'name' ],
        'peering_manager'               => [ 'notes' ],
        'physicalinterface'             => [ 'notes' ],
        'routers'                       => [ 'name', 'shortname', 'mgmt_host', 'software_version', 'operating_system', 'operating_system_version' ],
        'switch'                        => [ 'name', 'hostname', 'model', 'os', 'osVersion', 'serialNumber', 'notes' ],
        'switchport'                    => [ 'name', 'ifName', 'ifAlias' ],
        'user'                          => [ 'name' ],
        'user_remember_tokens'          => [ 'device' ],
        'vendor'                        => [ 'name', 'shortname' ],
        'virtualinterface'              => [ 'name', 'description' ],
        'vlan'                          => [ 'name', 'notes' ],
        'vlaninterface'                 => [ 'ipv4hostname', 'ipv6hostname', 'notes' ],
    ];

    /**
     * Columns that are shorter than 255 characters.
     */
    private const array LENGTHS = [
        'company_billing_detail.purchaseOrderNumber' => 50, 'contact.position' => 50, 'contact_group.name' => 20, 'cust.abbreviatedName' => 30,
        'docstore_customer_directories.name' => 100, 'docstore_customer_files.name' => 100, 'docstore_directories.name' => 100, 'docstore_files.name' => 100,
        'location.city' => 50,
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        foreach( self::FIELDS as $table => $columns ) {
            foreach( $columns as $column ) {
                $length = ( self::LENGTHS[ "{$table}.{$column}" ] ?? 255 ) - strlen( self::MARKER );
                DB::table( $table )->update( [ $column => DB::raw( "CONCAT( LEFT( COALESCE( `{$column}`, '' ), {$length} ), " . DB::getPdo()->quote( self::MARKER ) . ' )' ) ] );
            }
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        // (a document can only be viewed if its name ends in .txt or .md)
        return array_filter( PagesTest::pages(), fn( array $case ): bool => !preg_match( '#^/((admin/)?api|docstore/file/view)/#', $case[ 1 ] ) );
    }

    #[DataProvider( 'pages' )]
    public function testPageEscapesItsData( string $user, string $url ): void
    {
        $content = (string)$this->assertPageLoads( $user, $url )->getContent();

        $this->assertStringNotContainsString( '<x-raw>', $content, 'Data is not escaped' );

        // the tooltips of files are HTML themselves, so what is in them is escaped once more for the attribute
        $content = preg_replace( '/data-bs-html="true" title="[^"]*"/', '', $content );
        $this->assertStringNotContainsString( '&amp;lt;x-raw', $content, 'Data is escaped twice' );
        $this->assertDoesNotMatchRegularExpression( '/&amp;(#\d+|[a-z]+);/i', $content, 'An HTML entity is escaped, and so is shown as text' );
    }

    /**
     * The interfaces of a customer that is not active, of which the test data has none with ports.
     */
    public function testOrphanedInterfacesEscapeTheirData(): void
    {
        Customer::whereId( 2 )->update( [ 'status' => Customer::STATUS_SUSPENDED ] );

        $content = (string)$this->assertPageLoads( 'superuser', '/admin/interfaces/virtual/list-orphaned' )->getContent();

        $this->assertStringContainsString( e( SwitchPort::findOrFail( 3 )->name ), $content );
        $this->assertStringNotContainsString( '<x-raw>', $content, 'Data is not escaped' );
    }
}
