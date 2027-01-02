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

namespace Database\Seeders\Tests;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Supplementary data for the tests that open every page (Tests\Http\PagesTest and Tests\Browser\PagesTest).
 *
 * The CI fixture (CiTestDataSeeder) has no rows for several features, so pages that
 * view or edit a single record of those features cannot render. This seeder adds a
 * small set of such records on top of the CI fixture.
 *
 * Rows are inserted with explicit IDs and timestamps, and without model events, so that
 * every run produces the same URLs and the same HTML. It is run inside each test's
 * transaction, so it never changes the shared CI database or other tests' data.
 *
 * Customer 5 (imagine) owns the seeded customer user and customer admin user
 * (imcustuser / imcustadmin), so member-visible records belong to it.
 */
class PagesDataSeeder extends Seeder
{
    /**
     * The fixed timestamp used for created_at / updated_at on every seeded row.
     */
    public const string TIMESTAMP = '2026-01-15 10:00:00';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->patchPanels();
        $this->consoleServers();
        $this->customerRecords();
        $this->interfaceRecords();
        $this->userRecords();
    }

    /**
     * Patch panels: one active panel with a port in each main state, and one inactive panel.
     */
    private function patchPanels(): void
    {
        DB::table( 'patch_panel' )->insert( [
            [
                'id' => 1, 'cabinet_id' => 1, 'name' => 'PP-PAGES-1', 'colo_reference' => 'COLO-REF-0001',
                'cable_type' => 2, 'connector_type' => 3, 'installation_date' => '2025-01-01', 'port_prefix' => 'F',
                'active' => 1, 'colo_pp_type' => 1, 'chargeable' => 0, 'location_notes' => 'Row A, front of rack',
                'u_position' => 10, 'mounted_at' => 1, 'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
            ],
            [
                'id' => 2, 'cabinet_id' => 1, 'name' => 'PP-SNAPSHOT-2', 'colo_reference' => 'COLO-REF-0002',
                'cable_type' => 1, 'connector_type' => 1, 'installation_date' => '2024-01-01', 'port_prefix' => 'C',
                'active' => 0, 'colo_pp_type' => 0, 'chargeable' => 0, 'location_notes' => '',
                'u_position' => 12, 'mounted_at' => 2, 'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
            ],
        ] );

        $port = [
            'switch_port_id' => null, 'patch_panel_id' => 1, 'customer_id' => null, 'notes' => null,
            'assigned_at' => null, 'connected_at' => null, 'cease_requested_at' => null, 'ceased_at' => null,
            'last_state_change' => '2026-01-10', 'internal_use' => 0, 'chargeable' => 2, 'duplex_master_id' => null,
            'colo_circuit_ref' => null, 'ticket_ref' => null, 'private_notes' => null, 'owned_by' => 0,
            'loa_code' => null, 'description' => null, 'colo_billing_ref' => null,
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ];

        DB::table( 'patch_panel_port' )->insert( [
            // available
            array_merge( $port, [ 'id' => 1, 'number' => 1, 'state' => 1 ] ),
            // connected to customer 5 on switch port 9 (customer 5's physical interface 7)
            array_merge( $port, [
                'id' => 2, 'number' => 2, 'state' => 3, 'customer_id' => 5, 'switch_port_id' => 9,
                'assigned_at' => '2025-06-01', 'connected_at' => '2025-06-05', 'loa_code' => 'LOACODESNAPSHOT2',
                'colo_circuit_ref' => 'XC-0002', 'ticket_ref' => 'TICKET-0002', 'colo_billing_ref' => 'BILL-0002',
                'notes' => 'Public *note* for port 2.', 'private_notes' => 'Private note for port 2.',
                'description' => 'Customer 5 uplink', 'chargeable' => 1, 'owned_by' => 1,
            ] ),
            // awaiting cross connect for customer 2
            array_merge( $port, [
                'id' => 3, 'number' => 3, 'state' => 2, 'customer_id' => 2, 'assigned_at' => '2026-01-05',
                'loa_code' => 'LOACODESNAPSHOT3',
            ] ),
            // awaiting cease for customer 5
            array_merge( $port, [
                'id' => 4, 'number' => 4, 'state' => 4, 'customer_id' => 5, 'assigned_at' => '2024-03-01',
                'connected_at' => '2024-03-05', 'cease_requested_at' => '2026-01-08', 'loa_code' => 'LOACODESNAPSHOT4',
            ] ),
            // prewired to an unused switch port
            array_merge( $port, [ 'id' => 5, 'number' => 5, 'state' => 8, 'switch_port_id' => 10 ] ),
        ] );

        DB::table( 'patch_panel_port_history' )->insert( [
            'id' => 1, 'patch_panel_port_id' => 2, 'state' => 5, 'notes' => 'Previous connection.',
            'assigned_at' => '2023-01-01', 'connected_at' => '2023-01-05', 'cease_requested_at' => '2024-12-01',
            'ceased_at' => '2024-12-15', 'internal_use' => 0, 'chargeable' => 1, 'customer' => 'HEAnet',
            'switchport' => 'switch1::GigabitEthernet9', 'duplex_master_id' => null, 'number' => 2,
            'colo_circuit_ref' => 'XC-OLD-0002', 'ticket_ref' => null, 'private_notes' => null, 'owned_by' => 0,
            'description' => null, 'colo_billing_ref' => null, 'cust_id' => 2,
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'patch_panel_port_file' )->insert( [
            'id' => 1, 'patch_panel_port_id' => 2, 'name' => 'cross-connect-order.pdf', 'type' => 'application/pdf',
            'uploaded_at' => '2025-06-01 09:00:00', 'uploaded_by' => 'travis', 'size' => 2048, 'is_private' => 0,
            'storage_location' => 'ppp/2/cross-connect-order.pdf',
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'patch_panel_port_history_file' )->insert( [
            'id' => 1, 'patch_panel_port_history_id' => 1, 'name' => 'old-cross-connect-order.pdf',
            'type' => 'application/pdf', 'uploaded_at' => '2023-01-01 09:00:00', 'uploaded_by' => 'travis',
            'size' => 1024, 'is_private' => 0, 'storage_location' => 'ppp/2/old-cross-connect-order.pdf',
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );
    }

    /**
     * A console server with one connection for customer 5.
     */
    private function consoleServers(): void
    {
        DB::table( 'console_server' )->insert( [
            'id' => 1, 'vendor_id' => 1, 'cabinet_id' => 1, 'name' => 'cs1', 'hostname' => 'cs1.example.com',
            'model' => 'CS-48', 'serialNumber' => 'SN0001', 'active' => 1, 'notes' => 'Console server *notes*.',
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'consoleserverconnection' )->insert( [
            'id' => 1, 'custid' => 5, 'description' => 'imagine-rtr1', 'port' => '1', 'speed' => 9600,
            'parity' => 3, 'stopbits' => 1, 'flowcontrol' => 1, 'autobaud' => 0, 'notes' => 'Connection notes.',
            'console_server_id' => 1, 'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );
    }

    /**
     * Customer equipment and customer notes for customer 5.
     */
    private function customerRecords(): void
    {
        DB::table( 'custkit' )->insert( [
            'id' => 1, 'custid' => 5, 'cabinetid' => 1, 'name' => 'imagine-rtr1', 'descr' => 'Customer router',
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'cust_notes' )->insert( [
            [
                'id' => 1, 'customer_id' => 5, 'private' => 1, 'title' => 'Private test note',
                'note' => "A **private** note.\n\n* item one\n* item two",
                'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
            ],
            [
                'id' => 2, 'customer_id' => 5, 'private' => 0, 'title' => 'Public test note',
                'note' => 'A public note with a [link](https://www.example.com/).',
                'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
            ],
        ] );
    }

    /**
     * A learned MAC address, a configured layer 2 address and an sflow receiver on customer 5's interfaces.
     */
    private function interfaceRecords(): void
    {
        DB::table( 'macaddress' )->insert( [
            'id' => 1, 'virtualinterfaceid' => 6, 'firstseen' => '2026-01-01 09:00:00',
            'lastseen' => '2026-01-14 09:00:00', 'mac' => '0011223344aa',
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'l2address' )->insert( [
            'id' => 1, 'vlan_interface_id' => 6, 'mac' => '0011223344bb', 'firstseen' => '2026-01-01 09:00:00',
            'lastseen' => '2026-01-14 09:00:00', 'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'sflow_receiver' )->insert( [
            'id' => 1, 'virtual_interface_id' => 6, 'dst_ip' => '192.0.2.10', 'dst_port' => 6343,
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        // a day of peer-to-peer traffic between customers 5 and 2, for the p2p statistics table
        DB::table( 'p2p_daily_stats' )->insert( [
            'id' => 1, 'day' => '2026-01-14', 'cust_id' => 5, 'peer_id' => 2,
            'ipv4_total_in' => 1000000000, 'ipv4_total_out' => 2000000000,
            'ipv6_total_in' => 300000000, 'ipv6_total_out' => 400000000,
            'ipv4_max_in' => 50000000, 'ipv4_max_out' => 60000000,
            'ipv6_max_in' => 7000000, 'ipv6_max_out' => 8000000,
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );
    }

    /**
     * An app password for the superuser and a remember-me token for the customer user.
     */
    private function userRecords(): void
    {
        DB::table( 'app_passwords' )->insert( [
            'id' => 1, 'user_id' => 1, 'password' => '$2y$04$snapshotsnapshotsnapshOq7wQ3kQ0pW5tVq6Xy7z8a9b0c1d2e3f',
            'salt' => null, 'expires' => '2027-01-15 10:00:00', 'last_seen_at' => '2026-01-14 09:00:00',
            'last_seen_from' => '192.0.2.1', 'description' => 'Test app password',
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );

        DB::table( 'user_remember_tokens' )->insert( [
            'id' => 1, 'user_id' => 3, 'token' => 'pages-test-remember-token', 'device' => 'Test Browser',
            'ip' => '192.0.2.2', 'expires' => '2027-01-15 10:00:00', 'is_2fa_complete' => 0,
            'created_at' => self::TIMESTAMP, 'updated_at' => self::TIMESTAMP,
        ] );
    }
}
