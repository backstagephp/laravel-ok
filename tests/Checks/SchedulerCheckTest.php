<?php

use Illuminate\Support\Facades\Cache;
use Backstage\Laravel\OK\Enums\Status;
use Backstage\Laravel\OK\Checks\SchedulerCheck;

function heartbeatWrittenSecondsAgo(int $seconds): SchedulerCheck
{
    $check = new SchedulerCheck;

    Cache::driver($check->getCacheDriver())->put($check->getCacheKey(), now()->subSeconds($seconds)->timestamp);

    return $check;
}

it('fails when the scheduler has never left a heartbeat', function () {
    $check = new SchedulerCheck;

    Cache::driver($check->getCacheDriver())->forget($check->getCacheKey());

    expect($check->run())
        ->status->toBe(Status::FAILED)
        ->message->toBe('The schedule has not yet run.');
});

it('passes for a heartbeat that is under a minute old', function (int $seconds) {
    expect(heartbeatWrittenSecondsAgo($seconds)->run())
        ->status->toBe(Status::OK);
})->with([0, 30, 57, 59]);

it('passes for a heartbeat that is one missed run old', function () {
    expect(heartbeatWrittenSecondsAgo(90)->run())
        ->status->toBe(Status::OK);
});

it('passes up to and including the configured timeout', function () {
    expect(heartbeatWrittenSecondsAgo(120)->run())
        ->status->toBe(Status::OK);
});

it('fails once the heartbeat is older than the configured timeout', function () {
    expect(heartbeatWrittenSecondsAgo(121)->run())
        ->status->toBe(Status::FAILED)
        ->message->toBe('The last heartbeat from the scheduler was 2 minutes ago');
});

it('honours a timeout set by hand', function () {
    $check = heartbeatWrittenSecondsAgo(400);

    expect($check->setMaxHeartbeatTimeout(10)->run())->status->toBe(Status::OK);

    expect($check->setMaxHeartbeatTimeout(7)->run())->status->toBe(Status::OK);

    expect($check->setMaxHeartbeatTimeout(6)->run())->status->toBe(Status::FAILED);

    expect($check->getMaxHeartbeatTimeout())->toBe(6);
});

it('reports an age under a minute in seconds', function (int $seconds, string $expected) {
    expect(heartbeatWrittenSecondsAgo($seconds)->run())
        ->message->toBe("The last heartbeat from the scheduler was {$expected} ago");
})->with([
    [0, '0 seconds'],
    [1, '1 second'],
    [33, '33 seconds'],
    [57, '57 seconds'],
    [60, '1 minute'],
    [119, '1 minute'],
    [180, '3 minutes'],
]);

it('treats a heartbeat from the future as brand new', function () {
    $check = new SchedulerCheck;

    Cache::driver($check->getCacheDriver())->put($check->getCacheKey(), now()->addMinutes(5)->timestamp);

    expect($check->run())
        ->status->toBe(Status::OK)
        ->message->toBe('The last heartbeat from the scheduler was 0 seconds ago');
});
