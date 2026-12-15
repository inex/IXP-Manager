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

use Facebook\WebDriver\Remote\LocalFileDetector;
use Facebook\WebDriver\WebDriverBy;
use IXP\Models\Logo;
use IXP\Models\User;
use Laravel\Dusk\Browser;
use Override;
use Tests\DuskTestCase;
use Tests\Trait\ModifiesEnv;

class LogoControllerTest extends DuskTestCase
{
    use ModifiesEnv;

    const string LOGO1 = 'transparent-red-200x100.png';
    const string LOGO2 = 'transparent-logo1-40x20.png';

    const string OPAQUE_LOGO = 'opaque-red-200x100.png';

    #[Override]
    public function setUp(): void
    {
        parent::setUp();
        $this->deleteEnvValue('IXP_FE_FRONTEND_DISABLED_LOGO');
        $this->overrideEnv(['IXP_FE_FRONTEND_DISABLED_LOGO' => 'false']);
        $this->overrideEnv(['IXP_FE_LOGOS_REQUIRE_TRANSPARENCY' => 'true']);
        $this->awaitArtisanEnvReload();
    }

    /**
     * Test covering an admin user uploading/replacing/deleting a customer logo
     */
    public function testLogosAsSuperUser(): void
    {
        $this->browse( function( Browser $browser ) {

            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            $myUser = User::query()->where('username', 'travis')->first();

            $someUser = User::query()->where('username', 'hecustadmin')->first();
            $someCustomer = $someUser->customer;

            // Check overview page which displays customers with logos - none currently
            $browser->visit('admin/customer-logo/logos/');
            $this->assertCount(0, $browser->elements('#customer-logos-display img'));

            // Go to Manage page for someCustomer, and assert some basics that are on the page - text based on logo presence, and form settings
            $browser->visit('customer-logo/manage/' . $someCustomer->id)
                ->assertDontSee('Your Existing Logo')
                ->assertDontSee('Remove My Logo')
                ->assertSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // The Existing Logo is missing, and the cust id form field matches the customer id
            $this->assertNull($browser->element('#existing-logo'));
            $this->assertEquals((string) $someCustomer->id, $browser->element('input[name=id]')?->getAttribute('value'));

            // Upload the first logo. Admins aren't bound by transparent border rule.
            $fileInput = $browser->driver->findElement(WebDriverBy::id('logo'));
            $fileInput->setFileDetector(new LocalFileDetector());
            $fileInput->sendKeys($this->getLogoPath(self::OPAQUE_LOGO))
                ->submit();

            // User is redirected to customer overview page, see Logo uploaded message
            $browser->waitForRoute('customer@overview', ['cust' => $someCustomer->id])
                ->assertSee('Logo uploaded.')
            ;

            // Assert Logo Model state after upload
            $this->assertNotNull($someCustomer->logo);
            $this->assertEquals(2, $someCustomer->logo->customer_id);
            $this->assertEquals('', $someCustomer->logo->type);
            $this->assertEquals(80, $someCustomer->logo->height);
            $this->assertEquals(160, $someCustomer->logo->width);
            $this->assertEquals(self::OPAQUE_LOGO, $someCustomer->logo->original_name);
            $this->assertEquals('travis', $someCustomer->logo->uploaded_by);
            $this->assertNotNull($someCustomer->logo->created_at);
            $this->assertNotNull($someCustomer->logo->updated_at);
            $this->assertTrue(file_exists($someCustomer->logo->fullPath()));
            $this->assertEquals(sha1_file($someCustomer->logo->fullPath()) . '-' . $someCustomer->id . ".png", $someCustomer->logo->stored_name, "it is expected files are named after the sha1 of their contents");

            $logo1Id = $someCustomer->logo->id;

            // Overview page with customer logos now has one logo on it - the one we just uploaded
            $browser->visit('admin/customer-logo/logos/');
            $this->assertCount(1, $browser->elements('#customer-logos-display img'));
            $this->assertEquals(
                url('logos/' . $someCustomer->logo->shardedPath()),
                $browser->elements('#customer-logos-display img')[0]->getAttribute('src')
            );

            // Go to the Manage page for that customer again - there's different text now they have a logo
            $browser->visit('customer-logo/manage/' . $someCustomer->id)
                ->assertSee('Your Existing Logo')
                ->assertSee('Remove My Logo')
                ->assertSee('You have already provided a logo. If you would like to update it, please replace it below.')
                ->assertDontSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // This time #existing-logo is there. cust ID matches as before.
            $this->assertNotNull($browser->element('#existing-logo'));
            $this->assertEquals(
                url('/logos/'. $someCustomer->refresh()->logo->shardedPath()),
                $browser->element('#existing-logo')->getAttribute('src'),
                "existing-logo has the right URL"
            );
            $this->assertEquals((string) $someCustomer->id, $browser->element('input[name=id]')->getAttribute('value'));

            // Replace with the second logo
            $fileInput = $browser->driver->findElement(WebDriverBy::id('logo'));
            $fileInput->setFileDetector(new LocalFileDetector());
            $fileInput->sendKeys($this->getLogoPath(self::LOGO2))
                ->submit();

            $browser->waitForRoute('customer@overview', ['cust' => $someCustomer->id])
                ->assertSee('Logo uploaded.')
            ;

            // First logo has been deleted
            $this->assertDatabaseMissing(Logo::class, ['id' => $logo1Id]);

            // And the new one replaced it
            $someCustomer->refresh();
            $this->assertNotNull($someCustomer->logo);
            $this->assertNotEquals($logo1Id, $someCustomer->logo->id);
            $this->assertEquals(2, $someCustomer->logo->customer_id);
            $this->assertEquals('', $someCustomer->logo->type);
            $this->assertEquals(80, $someCustomer->logo->height);
            $this->assertEquals(160, $someCustomer->logo->width);
            $this->assertEquals(self::LOGO2, $someCustomer->logo->original_name);
            $this->assertEquals('travis', $someCustomer->logo->uploaded_by);
            $this->assertNotNull($someCustomer->logo->created_at);
            $this->assertNotNull($someCustomer->logo->updated_at);
            $this->assertTrue(file_exists($someCustomer->logo->fullPath()), "logo file exists");
            $this->assertEquals(sha1_file($someCustomer->logo->fullPath()) . '-' . $someCustomer->id . ".png", $someCustomer->logo->stored_name, "it is expected files are named after the sha1 of their contents");

            $browser->visit('customer-logo/manage/' . $someCustomer->id)
                ->assertSee('Your Existing Logo')
                ->assertSee('Remove My Logo')
                ->assertSee('You have already provided a logo. If you would like to update it, please replace it below.')
                ->assertDontSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // Again check the page has the right file info
            $this->assertNotNull($browser->element('#existing-logo'));
            $this->assertEquals(
                url('/logos/'. $someCustomer->logo->shardedPath()),
                $browser->element('#existing-logo')->getAttribute('src')
            );
            $this->assertEquals((string) $someCustomer->id, $browser->element('input[name=id]')->getAttribute('value'), "hidden form field is customer id");

            // Delete the logo
            $browser->click('#btn-delete')
                ->waitForText( 'Delete Logo' )
                ->waitForText( 'Do you really want to delete this logo?' )
                ->press( 'Delete' );

            $browser->waitForRoute('customer@overview', ['cust' => $someCustomer->id])
                ->assertSee('Logo deleted.');

            // Logo file doesn't exist anymore
            $this->assertFalse(file_exists($someCustomer->logo->fullPath()));

            // No customers have logos on the overview page
            $browser->visit('admin/customer-logo/logos/');
            $this->assertCount(0, $browser->elements('#customer-logos-display img'));

            $browser->visit('customer-logo/manage/' . $someCustomer->id)
                ->assertDontSee('Your Existing Logo')
                ->assertDontSee('Remove My Logo')
                ->assertSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            /**
             * Test super user managing their own user, no ID in url
             */

            // The manage page can be loaded without a customer id. For superuser AND cust users this means show my current customer.
            $browser->visit('customer-logo/manage')
                ->assertSee('INEX / Manage Logo')
                ->assertDontSee('Your Existing Logo')
                ->assertDontSee('Remove My Logo')
                ->assertSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // customer ID is set..
            $this->assertEquals((string) $myUser->customer->id, $browser->element('input[name=id]')?->getAttribute('value'));

            // Upload logo
            $fileInput = $browser->driver->findElement(WebDriverBy::id('logo'));
            $fileInput->setFileDetector(new LocalFileDetector());
            $fileInput->sendKeys($this->getLogoPath(self::LOGO1))
                ->submit();

            // User is redirected to customer overview page, see Logo uploaded message
            $browser->waitForRoute('customer@overview', ['cust' => $myUser->id])
                ->assertSee('Logo uploaded.')
            ;

            // Delete the logo
            $browser->visit('customer-logo/manage')
                ->click('#btn-delete')
                ->waitForText( 'Delete Logo' )
                ->waitForText( 'Do you really want to delete this logo?' )
                ->press( 'Delete' );

            $browser->waitForRoute('customer@overview', ['cust' => $myUser->id])
                ->assertSee('Logo deleted.');
        } );
    }


    /**
     * Test covering an admin user uploading/replacing/deleting a customer logo
     */
    public function testLogosAsCustUser(): void
    {
        $this->browse( function( Browser $browser ) {

            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'hecustadmin' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/dashboard' );

            $myUser = User::query()->where('username', 'hecustadmin')->first();
            $myCustomer = $myUser->customer;

            // Go to Manage page for someCustomer, and assert some basics that are on the page - text based on logo presence, and form settings
            $browser->visit('customer-logo/manage')
                ->assertDontSee('Your Existing Logo')
                ->assertDontSee('Remove My Logo')
                ->assertSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // The Existing Logo is missing, and the cust id form field matches the customer id
            $this->assertNull($browser->element('#existing-logo'));
            $this->assertEquals((string) $myCustomer->id, $browser->element('input[name=id]')?->getAttribute('value'));

            // Attempt to upload opaque logo - denied
            $fileInput = $browser->driver->findElement(WebDriverBy::id('logo'));
            $fileInput->setFileDetector(new LocalFileDetector());
            $fileInput->sendKeys($this->getLogoPath(self::OPAQUE_LOGO))
                ->submit();

            // User is redirected to customer overview page, see Logo uploaded message
            $browser->waitForLocation( "/customer-logo/manage" )
                ->assertSee('The logo must have a transparent background.')
            ;

            // Upload logo with border transparency
            $fileInput = $browser->driver->findElement(WebDriverBy::id('logo'));
            $fileInput->setFileDetector(new LocalFileDetector());
            $fileInput->sendKeys($this->getLogoPath(self::LOGO1))
                ->submit();

            // User is redirected to customer overview page, see Logo uploaded message
            $browser->waitForRoute( "dashboard@index" )
                ->assertSee('Logo uploaded.')
            ;

            // Assert Logo Model state after upload
            $this->assertNotNull($myCustomer->logo);
            $this->assertEquals(2, $myCustomer->logo->customer_id);
            $this->assertEquals('', $myCustomer->logo->type);
            $this->assertEquals(80, $myCustomer->logo->height);
            $this->assertEquals(160, $myCustomer->logo->width);
            $this->assertEquals(self::LOGO1, $myCustomer->logo->original_name);
            $this->assertEquals('hecustadmin', $myCustomer->logo->uploaded_by);
            $this->assertNotNull($myCustomer->logo->created_at);
            $this->assertNotNull($myCustomer->logo->updated_at);
            $this->assertTrue(file_exists($myCustomer->logo->fullPath()));
            $this->assertEquals(sha1_file($myCustomer->logo->fullPath()) . '-' . $myCustomer->id . ".png", $myCustomer->logo->stored_name, "it is expected files are named after the sha1 of their contents");

            $logo1Id = $myCustomer->logo->id;

            // Go to the Manage page for that customer again - there's different text now they have a logo
            // Test specifying the custid, since why not, its how we're linked to currently
            $browser->visit('customer-logo/manage/' . $myCustomer->id)
                ->assertSee('Your Existing Logo')
                ->assertSee('Remove My Logo')
                ->assertSee('You have already provided a logo. If you would like to update it, please replace it below.')
                ->assertDontSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // This time #existing-logo is there. cust ID matches as before.
            $this->assertNotNull($browser->element('#existing-logo'));
            $this->assertEquals(
                url('/logos/'. $myCustomer->refresh()->logo->shardedPath()),
                $browser->element('#existing-logo')->getAttribute('src'),
                "existing-logo has the right URL"
            );
            $this->assertEquals((string) $myCustomer->id, $browser->element('input[name=id]')->getAttribute('value'));

            // Replace with the second logo
            $fileInput = $browser->driver->findElement(WebDriverBy::id('logo'));
            $fileInput->setFileDetector(new LocalFileDetector());
            $fileInput->sendKeys($this->getLogoPath(self::LOGO2))
                ->submit();

            $browser->waitForRoute( "dashboard@index" )
                ->assertSee('Logo uploaded.')
            ;

            // First logo has been deleted
            $this->assertDatabaseMissing(Logo::class, ['id' => $logo1Id]);

            // And the new one replaced it
            $myCustomer->refresh();
            $this->assertNotNull($myCustomer->logo);
            $this->assertNotEquals($logo1Id, $myCustomer->logo->id);
            $this->assertEquals(2, $myCustomer->logo->customer_id);
            $this->assertEquals('', $myCustomer->logo->type);
            $this->assertEquals(80, $myCustomer->logo->height);
            $this->assertEquals(160, $myCustomer->logo->width);
            $this->assertEquals(self::LOGO2, $myCustomer->logo->original_name);
            $this->assertEquals('hecustadmin', $myCustomer->logo->uploaded_by);
            $this->assertNotNull($myCustomer->logo->created_at);
            $this->assertNotNull($myCustomer->logo->updated_at);
            $this->assertTrue(file_exists($myCustomer->logo->fullPath()), "logo file exists");
            $this->assertEquals(sha1_file($myCustomer->logo->fullPath()) . '-' . $myCustomer->id . ".png", $myCustomer->logo->stored_name, "it is expected files are named after the sha1 of their contents");

            $browser->visit('customer-logo/manage/' . $myCustomer->id)
                ->assertSee('Your Existing Logo')
                ->assertSee('Remove My Logo')
                ->assertSee('You have already provided a logo. If you would like to update it, please replace it below.')
                ->assertDontSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;

            // Again check the page has the right file info
            $this->assertNotNull($browser->element('#existing-logo'));
            $this->assertEquals(
                url('/logos/'. $myCustomer->logo->shardedPath()),
                $browser->element('#existing-logo')->getAttribute('src')
            );
            $this->assertEquals((string) $myCustomer->id, $browser->element('input[name=id]')->getAttribute('value'), "hidden form field is customer id");


            // just to prove something - non-superusers don't get control over the customer via route parameter..
            // only admins get the company name up the top, so just check the logo
            $browser->visit('customer-logo/manage/2');
            $this->assertEquals(
                url('/logos/'. $myCustomer->refresh()->logo->shardedPath()),
                $browser->element('#existing-logo')->getAttribute('src'),
                "existing-logo has the right URL"
            );
            $browser->visit('customer-logo/manage/2');
            $this->assertEquals(
                url('/logos/'. $myCustomer->refresh()->logo->shardedPath()),
                $browser->element('#existing-logo')->getAttribute('src'),
                "existing-logo has the right URL"
            );


            // Delete the logo
            $browser->click('#btn-delete')
                ->waitForText( 'Delete Logo' )
                ->waitForText( 'Do you really want to delete this logo?' )
                ->press( 'Delete' );

            $browser->waitForRoute( 'dashboard@index' )
                ->assertSee('Logo deleted.');

            // Logo file doesn't exist anymore
            $this->assertFalse(file_exists($myCustomer->logo->fullPath()));

            $browser->visit('customer-logo/manage/' . $myCustomer->id)
                ->assertDontSee('Your Existing Logo')
                ->assertDontSee('Remove My Logo')
                ->assertSee('If you would like your logo displayed on our website, please upload your logo below.')
            ;
        } );
    }

    /**
     * Gets the path of the logo file by it's filename
     */
    private function getLogoPath(string $fileName): string
    {
        return base_path( 'data/ci/known-good/logos/' . $fileName );
    }
}