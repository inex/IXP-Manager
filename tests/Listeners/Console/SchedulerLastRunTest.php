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

namespace Tests\Listeners\Console;

use Carbon\Carbon;
use Illuminate\Console\Events\CommandStarting;
use IXP\Listeners\Console\SchedulerLastRun;
use IXP\Models\TaskLastRun;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class SchedulerLastRunTest extends TestCase
{
    public function testListener()
    {
        $now = Carbon::now();
        Carbon::setTestNow($now);

        $this->assertDatabaseMissing(TaskLastRun::class, [
            'task_key' => TaskLastRun::SCHEDULER_CRON_JOB,
        ]);
        new SchedulerLastRun()->handle(new CommandStarting("another-command", new ArrayInput([]), new BufferedOutput()));

        $this->assertDatabaseMissing(TaskLastRun::class, [
            'task_key' => TaskLastRun::SCHEDULER_CRON_JOB,
        ]);

        new SchedulerLastRun()->handle(new CommandStarting("scheduler:run", new ArrayInput([]), new BufferedOutput()));

        $this->assertDatabaseHas(TaskLastRun::class, [
            'task_key' => TaskLastRun::SCHEDULER_CRON_JOB,
            'last_run_at' => $now,
        ]);
    }
}