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

namespace Tests\Trait;

use IXP\Models\PatchPanel;
use IXP\Models\PatchPanelPort;

/**
 * Creates patch panels for tests, as the CI test database has none.
 */
trait CreatesPatchPanels
{
    /**
     * Create a fibre patch panel in the CI cabinet, with all of its ports available.
     *
     * @param array<string, mixed> $attributes
     */
    protected function createPatchPanel( int $ports = 6, array $attributes = [] ): PatchPanel
    {
        $pp = PatchPanel::create( [
            'name'              => 'PP Test 1',
            'colo_reference'    => 'COLO-PP-1',
            'cabinet_id'        => 1,
            'cable_type'        => PatchPanel::CABLE_TYPE_SMF,
            'connector_type'    => PatchPanel::CONNECTOR_TYPE_LC,
            'port_prefix'       => 'F',
            'installation_date' => '2026-01-01',
            'location_notes'    => '',
            'chargeable'        => PatchPanelPort::CHARGEABLE_NO,
            'mounted_at'        => PatchPanel::MOUNTED_AT_FRONT,
            'u_position'        => 10,
            'active'            => true,
            ...$attributes,
        ] );

        $pp->createPorts( $ports );

        return $pp;
    }

    /**
     * The patch panel's port with the given number.
     */
    protected function port( PatchPanel $pp, int $number ): PatchPanelPort
    {
        return $pp->patchPanelPorts()->where( 'number', $number )->firstOrFail();
    }
}
