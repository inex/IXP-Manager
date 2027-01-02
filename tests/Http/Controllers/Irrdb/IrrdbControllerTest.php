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

namespace Tests\Http\Controllers\Irrdb;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use IXP\Jobs\UpdateIrrdb;
use IXP\Models\Customer;
use IXP\Models\CustomerToUser;
use IXP\Models\IrrdbConfig;
use IXP\Models\User;
use IXP\Models\VirtualInterface;
use IXP\Models\VlanInterface;
use Tests\TestCase;

class IrrdbControllerTest extends TestCase
{
    private Customer $customer;
    private User $user;
    private CustomerToUser $cust2User;
    private VirtualInterface $vi;
    private VlanInterface $vli;

    public function setUp(): void
    {
        parent::setUp();

        $ripe = IrrdbConfig::where('source', 'RIPE')->firstOrFail();

        $this->customer = Customer::create([
            'name' => 'Test Customer',
            'irrdb' => $ripe->id,
            'autsys' => 1213,
            'peeringmacro' => 'AS-TEST',
            'status' => Customer::STATUS_NORMAL,
        ] );
        $this->user = User::create();
        $this->user->custid = $this->customer->id;
        $this->user->save();
        $this->cust2User = CustomerToUser::forceCreate([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'privs' => User::AUTH_CUSTUSER,
        ]);
        $this->vi = VirtualInterface::create([
            'custid' => $this->customer->id,
        ] );
        $this->vli = VlanInterface::create([
            'virtualinterfaceid' => $this->vi->id,
            'rsclient' => true,
            'irrdbfilter' => true,
        ] );
    }

    public function testUpdateWhenNoData()
    {
        $this->vli->ipv4enabled = true;
        $this->vli->save();
        Queue::fake();

        $this->assertFalse(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
        $this->assertFalse(\Cache::get('updated-irrdb-asn-4-' . $this->customer->id, false));

        $this->actingAs($this->user);
        $response = $this->post('irrdb/update/' . $this->customer->id . '/asn/4');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('irrdb@list', [ 'cust' => $this->customer->id, 'type' => 'asn', 'protocol' => 4 ] );

        Queue::assertPushed(UpdateIrrdb::class, function (UpdateIrrdb $job) {
            return $job->customer->id === $this->customer->id &&
                $job->type === 'asn' &&
                $job->protocol === 4;
        });
        $this->assertTrue(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
    }

    public function testUpdateNoJobWhenCached()
    {
        $this->vli->ipv4enabled = true;
        $this->vli->save();
        Queue::fake();

        $this->assertFalse(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
        \Cache::put('updated-irrdb-asn-4-' . $this->customer->id, []);

        $this->actingAs($this->user);
        $response = $this->post('irrdb/update/' . $this->customer->id . '/asn/4');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('irrdb@list', [ 'cust' => $this->customer->id, 'type' => 'asn', 'protocol' => 4 ] );

        Queue::assertNotPushed(UpdateIrrdb::class);
        $this->assertFalse(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
    }

    public function testUpdateAdminCanBustCache()
    {
        $this->cust2User->privs = User::AUTH_SUPERUSER;
        $this->cust2User->save();
        $this->vli->ipv4enabled = true;
        $this->vli->save();
        Queue::fake();

        $this->assertFalse(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
        \Cache::put('updated-irrdb-asn-4-' . $this->customer->id, []);

        $this->actingAs($this->user);
        $response = $this->post('irrdb/update/' . $this->customer->id . '/asn/4?reset_cache=1');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('irrdb@list', [ 'cust' => $this->customer->id, 'type' => 'asn', 'protocol' => 4 ] );

        Queue::assertPushed(UpdateIrrdb::class, function (UpdateIrrdb $job) {
            return $job->customer->id === $this->customer->id &&
                $job->type === 'asn' &&
                $job->protocol === 4;
        });
        $this->assertTrue(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
        $this->assertFalse(\Cache::get('updated-irrdb-asn-4-' . $this->customer->id, false));  // not there until job runs
    }

    public function testUpdateNonAdminCannotBustCache()
    {
        $this->cust2User->privs = User::AUTH_CUSTADMIN;
        $this->cust2User->save();
        $this->vli->ipv4enabled = true;
        $this->vli->save();
        Queue::fake();

        $this->assertFalse(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
        \Cache::put('updated-irrdb-asn-4-' . $this->customer->id, []);

        $this->actingAs($this->user);
        $response = $this->post('irrdb/update/' . $this->customer->id . '/asn/4?reset_cache=1');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('irrdb@list', [ 'cust' => $this->customer->id, 'type' => 'asn', 'protocol' => 4 ] );

        Queue::assertNotPushed(UpdateIrrdb::class);
        $this->assertFalse(\Cache::get('updating-irrdb-asn-4-' . $this->customer->id, false));
    }

    /**
     * If bgpq cannot be found or fails, the page says so, and how to fix it is only for those who can.
     */
    public function testUpdateSaysWhatIsWrong(): void
    {
        $this->vli->ipv4enabled = true;
        $this->vli->save();
        config()->set( 'ixp.irrdb.utility', 'bgpq3' );
        $list = route( 'irrdb@list', [ 'cust' => $this->customer->id, 'type' => 'prefix', 'protocol' => 4 ] );

        foreach( [ 'not-installed' => 'IXP_IRRDB_BGPQ3_PATH to its full path', 'false' => 'Error executing command' ] as $utility => $reason ) {
            config()->set( 'ixp.irrdb.bgpq3.path', $utility );

            foreach( [ User::AUTH_SUPERUSER => true, User::AUTH_CUSTUSER => false ] as $privs => $seesReason ) {
                $this->cust2User->privs = $privs;
                $this->cust2User->save();

                $this->actingAs( $this->user->fresh() )->post( "irrdb/update/{$this->customer->id}/prefix/4" )->assertRedirect( $list );
                $this->assertFalse( Cache::get( 'updating-irrdb-prefix-4-' . $this->customer->id, false ) );

                $page = $this->get( $list )->assertOk()->assertSee( 'The IRRDB could not be queried.' );
                $seesReason ? $page->assertSee( $reason )->assertSee( documentation_url( 'features/irrdb/' ) ) : $page->assertDontSee( $reason );
            }
        }
    }
}
