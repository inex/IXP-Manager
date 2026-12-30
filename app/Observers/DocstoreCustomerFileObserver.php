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

namespace IXP\Observers;

use Cache;

use IXP\Models\{
    DocstoreCustomerDirectory,
    DocstoreCustomerFile,
    User
};

/**
 * A user is only shown the directories with files that they can see, so a changed file can change that list.
 */
class DocstoreCustomerFileObserver
{
    public function saved( DocstoreCustomerFile $file ): void
    {
        $this->clearCacheOfHierarchies( $file );
    }

    public function deleted( DocstoreCustomerFile $file ): void
    {
        $this->clearCacheOfHierarchies( $file );
    }

    private function clearCacheOfHierarchies( DocstoreCustomerFile $file ): void
    {
        foreach( array_keys( User::$PRIVILEGES_ALL ) as $priv ) {
            Cache::forget( DocstoreCustomerDirectory::CACHE_KEY_FOR_CUSTOMER_USER_CLASS_HIERARCHY . $file->cust_id . '_' . $priv );
        }
    }
}
