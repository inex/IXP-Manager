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


use Laravel\Dusk\Browser;

use Tests\DuskTestCase;
use Tests\Trait\ModifiesEnv;
use Throwable;

/**
 * Settings Controller
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Tests\Browser
 * @copyright  Copyright (C) 2009 - 2025 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class SettingsControllerTest extends DuskTestCase
{
    use ModifiesEnv;

    /**
     * The expected .env file contents before we go messing with it
     * @var string|null
     */
    private ?string $test_env = null;

    #[\Override]
    public function setUp(): void
    {
        // Can't save this env, we're going to modify it after login
        $this->overwriteEnvFile(file_get_contents( __DIR__ . '/../../.env.ci' ));

        parent::setUp();
    }
    
    /**
     * @throws Throwable
     */
    public function testSettings(): void
    {
        $this->browse( function( Browser $browser ) {
            $browser->resize( 1600, 1200 )
                ->visit( '/logout' )
                ->visit( '/login' )
                ->type( 'username', 'travis' )
                ->type( 'password', 'travisci' )
                ->press( '#login-btn' )
                ->waitForLocation( '/admin/dashboard' );

            // Modify env to avoid the password validation rule, then save the new one for before/after etc
            $this->replaceEnvAttr("PASSWORD_POLICY_MINIMUM_LENGTH=8", 'PASSWORD_POLICY_MINIMUM_LENGTH=15');
            $this->awaitArtisanEnvReload();
            $this->test_env = file_get_contents( $this->getEnvFileLocation() );

            $browser->visit( route( 'settings@index' ) )
                ->assertSee( 'IXP Manager Settings' )
                ->assertSee( '.env last modified: ' );

            $browser->press( 'Admin' )
                ->waitForText( 'Channel Group Start' )
                ->assertInputValue( 'channelgroup_start', '1' )
                ->assertInputValue( 'channelgroup_end', '1000' );
            
            $browser->driver->executeScript( 'window.scrollTo(0, 3000);' );
            
            $browser->press( 'Save Changes' )
                ->waitForText( 'Settings have been successfully updated' );
            
            // ensure a save with no changes yields no changes in the .env file

            $this->assertEquals( trim($this->test_env), trim(file_get_contents( $this->getEnvFileLocation() )));
            
            // change some values to check validation
            $browser->press( 'Route Servers' )
                ->waitForText( 'Minimum IPv4 Subnet Size' )
                ->type( 'rs_rpki_rtr1_port', 'this_is_not_an_integer' )
                ->driver->executeScript( 'window.scrollTo(0, 3000);' );
            
            $browser->press( 'Save Changes' )
                ->waitForText( 'There were validation errors with your settings' )
                ->assertSee( 'The rs rpki rtr1 port must be an integer' );
            
            // ensure still no changes
            $this->assertEquals( trim($this->test_env), trim(file_get_contents( $this->getEnvFileLocation() )));
            
            // change some values to check validation
            $browser->press( 'Route Servers' )
                ->waitForText( 'Minimum IPv4 Subnet Size' )
                ->type( 'rs_rpki_rtr1_port', "12345" )
                ->driver->executeScript( 'window.scrollTo(0, 3000);' );
            
            $browser->press( 'Save Changes' )
                ->waitForText( 'Settings have been successfully updated' );
            
            $nenv = file_get_contents( $this->getEnvFileLocation() );
            
            // now we have a change
            $this->assertNotEquals( $this->test_env, $nenv );

            // we substituted 3323 for 12345
            $this->assertEquals( strlen( trim($nenv) ), strlen( trim($this->test_env) ) + 1 );
            
            $this->assertStringContainsString( 'IXP_RPKI_RTR1_PORT=3323', $this->test_env );
            $this->assertStringNotContainsString( 'IXP_RPKI_RTR1_PORT=12345', $this->test_env );
            
            $this->assertStringNotContainsString( 'IXP_RPKI_RTR1_PORT=3323', $nenv );
            $this->assertStringContainsString( 'IXP_RPKI_RTR1_PORT=12345', $nenv );

            // Test unsetting a text value, should be removed from the .env
            $browser->press( 'Route Servers' )
                ->waitForText( 'Minimum IPv4 Subnet Size' )
                ->clear( 'rs_rpki_rtr1_port' )
                ->driver->executeScript( 'window.scrollTo(0, 3000);' );
            $browser->press( 'Save Changes' )
                ->waitForText( 'Settings have been successfully updated' );

            $nenv = file_get_contents( $this->getEnvFileLocation() );
            $this->assertStringNotContainsString( 'IXP_RPKI_RTR1_PORT', $nenv );

            // the env var is empty, it'll go back to the configured default
            $browser->press( 'Route Servers' )
                ->waitForText( 'Minimum IPv4 Subnet Size' );
            $element = $browser->element("#rs_rpki_rtr1_port");
            $this->assertEquals("3323", $element->getAttribute('value'));

            // Test out changing a boolean setting, since we write true/false to config now
            $this->assertStringContainsString( 'IXP_FE_FRONTEND_DISABLED_APP_PASSWORD=0', $nenv );

            $browser
                ->press( 'Features' )
                ->waitForText('Application-Specific Passwords')
                ->uncheck('app-passwords')
                ->driver->executeScript( 'window.scrollTo(0, 3000);' );
            $browser->press( 'Save Changes' )
                ->waitForText( 'Settings have been successfully updated' );

            $nenv = file_get_contents( $this->getEnvFileLocation() );
            $this->assertStringContainsString( 'IXP_FE_FRONTEND_DISABLED_APP_PASSWORD=true', $nenv );

            $browser->check('app-passwords')
                ->driver->executeScript( 'window.scrollTo(0, 3000);' );
            $browser->press( 'Save Changes' )
                ->waitForText( 'Settings have been successfully updated' );

            $nenv = file_get_contents( $this->getEnvFileLocation() );
            $this->assertStringContainsString( 'IXP_FE_FRONTEND_DISABLED_APP_PASSWORD=false', $nenv );

            // Test not-writable warning, and that form submit is disabled
            $originalMode = fileperms( $this->getEnvFileLocation() ) & 0777;

            chmod($this->getEnvFileLocation(), $originalMode & ~0222); # remove readable bit from permissions
            sleep(1);

            $browser->visit( route( 'settings@index' ) )
                ->assertSee( 'Server has no write permissions for .env file. Changes disabled.' );

            $this->assertEquals("true", $browser->element("#envForm #updateButton")->getAttribute("disabled"), "expect form to be disabled when .env is not writable");

            chmod($this->getEnvFileLocation(), $originalMode); # restore original permissions, whatever they were

            $browser->visit( route( 'settings@index' ) )
                ->assertDontSee( 'Server has no write permissions for .env file. Changes disabled.' );
        } );
    }
}
