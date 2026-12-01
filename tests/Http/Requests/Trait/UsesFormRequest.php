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

namespace Tests\Http\Requests\Trait;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use IXP\Models\User;

trait UsesFormRequest
{
    /**
     * @template T of FormRequest
     * @param class-string<T> $class
     * @return T
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    protected function resolveFormRequest( string $class, string $routeName, array $routeParams, array $data, ?User $user ): FormRequest
    {
        $router = app( Router::class );
        $route  = $router->getRoutes()->getByName( $routeName )
            ?? throw new \InvalidArgumentException( "No route named '{$routeName}'" );

        $base   = Request::create( route( $routeName, $routeParams ), $route->methods()[0], $data );

        $route->bind( $base );
        $router->substituteBindings( $route );
        $router->substituteImplicitBindings( $route );

        app()->instance( 'request', $base );
        $base->setRouteResolver( fn() => $route );
        $base->setUserResolver( fn() => $user );

        return app()->make( $class );
    }
}