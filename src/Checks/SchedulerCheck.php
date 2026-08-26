<?php

namespace Backstage\Laravel\OK\Checks;

use Illuminate\Support\Facades\Cache;
use Backstage\Laravel\OK\Checks\Base\Check;
use Backstage\Laravel\OK\Checks\Base\Result;

class SchedulerCheck extends Check
{
    protected string $cacheKey = 'laravel-ok:scheduler-check:heartbeat';

    protected string $cacheDriver;

    /**
     * How old the heartbeat may get, in minutes, before the scheduler counts as
     * down.
     *
     * `ok:scheduler-heartbeat` belongs on the schedule every minute, so a
     * healthy heartbeat is already up to a minute old by the time it is read,
     * and a scheduler run that starts a few seconds late pushes it past that.
     * Anything under two minutes therefore reports a working scheduler as
     * broken; two forgives one missed heartbeat and not a second.
     */
    protected int $maxHeartbeatTimeout = 2;

    public function cacheDriver(string $name): static
    {
        $this->cacheDriver = $name;

        return $this;
    }

    public function setMaxHeartbeatTimeout(int $maxHeartbeatTimeout): static
    {
        $this->maxHeartbeatTimeout = $maxHeartbeatTimeout;

        return $this;
    }

    public function getMaxHeartbeatTimeout(): int
    {
        return $this->maxHeartbeatTimeout;
    }

    public function getCacheDriver(): string
    {
        return $this->cacheDriver ?? config('cache.default');
    }

    public function getCacheKey(): string
    {
        return $this->cacheKey;
    }

    public function run(): Result
    {
        $result = Result::new();

        $lastHeartbeat = Cache::driver($this->getCacheDriver())->get($this->getCacheKey());

        if (is_null($lastHeartbeat)) {
            return $result->failed('The schedule has not yet run.');
        }

        $secondsPassed = $this->secondsSince((int) $lastHeartbeat);

        $message = 'The last heartbeat from the scheduler was '.$this->describeAge($secondsPassed).' ago';

        if ($secondsPassed > $this->maxHeartbeatTimeout * 60) {
            return $result->failed($message);
        }

        return $result->ok($message);
    }

    /**
     * The age of the heartbeat in whole seconds.
     *
     * Subtracted by hand rather than by `diffInSeconds()`, because that method
     * answers differently depending on the Carbon behind the Laravel this
     * package is installed on: Carbon 2 returns the absolute difference, Carbon
     * 3 a signed one. A heartbeat that sits a moment in the future — the clock
     * stepped back, or the machine writing it runs slightly ahead of the one
     * reading it — should read as nought either way, rather than as an age that
     * is either negative and passes every threshold or positive and fails them.
     */
    protected function secondsSince(int $timestamp): int
    {
        return max(0, now()->getTimestamp() - $timestamp);
    }

    /**
     * The age in the unit a reader can act on.
     *
     * The threshold is a matter of minutes, but almost every age reported is
     * under one, and rounding those to minutes is what had a heartbeat of well
     * under a minute report itself as "1 minutes".
     */
    protected function describeAge(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds === 1 ? '1 second' : "{$seconds} seconds";
        }

        $minutes = intdiv($seconds, 60);

        return $minutes === 1 ? '1 minute' : "{$minutes} minutes";
    }
}
