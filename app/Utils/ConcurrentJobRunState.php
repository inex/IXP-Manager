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

namespace IXP\Utils;

/**
 * Tracks the state of a single ConcurrentJobRunner::run() call: which tasks have
 * finished, the results of successful tasks, and each task's envelope signing key.
 *
 * @internal Used by ConcurrentJobRunner only.
 */
final class ConcurrentJobRunState
{
    /**
     * HMAC key per task, used by the child process to sign its result envelope
     *
     * @var array<int|string, string>
     */
    private array $envelopeKeys = [];

    /**
     * Keys of finished tasks (successful or failed), in completion order
     *
     * @var array<int|string, true>
     */
    private array $finished = [];

    /**
     * Results of successful tasks, keyed by task key
     *
     * @var array<int|string, mixed>
     */
    private array $results = [];

    /**
     * @param array<int|string> $taskKeys
     */
    public function __construct( array $taskKeys )
    {
        foreach( $taskKeys as $key ) {
            $this->envelopeKeys[ $key ] = bin2hex( random_bytes( 32 ) );
        }
    }

    public function envelopeKey( int|string $key ): string
    {
        return $this->envelopeKeys[ $key ];
    }

    public function isFinished( int|string $key ): bool
    {
        return isset( $this->finished[ $key ] );
    }

    public function markFinished( int|string $key ): void
    {
        $this->finished[ $key ] = true;
    }

    public function recordResult( int|string $key, mixed $result ): void
    {
        $this->results[ $key ] = $result;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function results(): array
    {
        return $this->results;
    }

    /**
     * Percentage of tasks finished, counting failures as finished
     */
    public function progress(): float
    {
        return round( ( count( $this->finished ) / count( $this->envelopeKeys ) ) * 100 );
    }
}
