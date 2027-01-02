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

namespace Tests;

use Facebook\WebDriver\Remote\DriverCommand;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Override;

/**
 * A web driver that waits before each action, so that a person can follow a Dusk test in the browser.
 *
 * Used when the DUSK_SLOW environment variable is set (see DuskTestCase). Only actions are slowed down, not the
 * checks between them, so that tests which wait for something to happen do not time out.
 */
class SlowWebDriver extends RemoteWebDriver
{
    private const array ACTIONS = [
        DriverCommand::GET,
        DriverCommand::REFRESH,
        DriverCommand::CLICK_ELEMENT,
        DriverCommand::SEND_KEYS_TO_ELEMENT,
        DriverCommand::ACTIONS,
    ];

    #[Override]
    public function execute( $command_name, $params = [] )
    {
        if( in_array( $command_name, self::ACTIONS, true ) ) {
            usleep( 1000 * (int) getenv( 'DUSK_SLOW' ) );
        }

        return parent::execute( $command_name, $params );
    }
}
