<?php

/*
 * Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee.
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

namespace IXP\Providers;

use Former;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use IXP\Models\{
    DocstoreCustomerDirectory,
    DocstoreCustomerFile,
    DocstoreDirectory,
    DocstoreFile
};
use IXP\Observers\DocstoreCustomerDirectoryObserver;
use IXP\Observers\DocstoreCustomerFileObserver;
use IXP\Observers\DocstoreDirectoryObserver;
use IXP\Observers\DocstoreFileObserver;
use IXP\Utils\Former\Framework\TwitterBootstrap4;

/**
 * App Service Provider
 *
 * @author     Barry O'Donovan <barry@islandbridgenetworks.ie>
 * @author     Yann Robin <yann@islandbridgenetworks.ie>
 * @category   IXP
 * @package    IXP\Providers
 * @copyright  Copyright (C) 2009 - 2021 Internet Neutral Exchange Association Company Limited By Guarantee
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU GPL V2.0
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        view()->composer( [ 'telescope::layout' ], function ( $view ) {
            $view->with( 'telescopeScriptVariables', [
                'path'      => config( 'telescope.url_path' ),
                'timezone'  => config('app.timezone'),
                'recording' => !cache('telescope:pause-recording'),
            ]);
        });

        Former::framework( TwitterBootstrap4::class );
        // our versions of Former's form elements, where we have one, replace its own
        $this->app->make( 'former.dispatcher' )->addRepository( 'IXP\\Utils\\Former\\Fields\\' );
        // observer for docstore directory
        DocstoreDirectory::observe( DocstoreDirectoryObserver::class );
        // observer for docstore customer directory
        DocstoreCustomerDirectory::observe( DocstoreCustomerDirectoryObserver::class );
        // observers for the files in them
        DocstoreFile::observe( DocstoreFileObserver::class );
        DocstoreCustomerFile::observe( DocstoreCustomerFileObserver::class );

        Paginator::useBootstrap();
    }

    /**
     * Register any application services.
     *
     * This service provider is a great spot to register your various container
     * bindings with the application. As you can see, we are registering our
     * "Registrar" implementation here. You can add your own bindings too!
     *
     * @return void
     */
    #[\Override]
    public function register(): void
    {

    }
}
