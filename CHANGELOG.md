# Changelog

All notable changes to `Laravel OK` will be documented in this file.

## v1.1.0 - 2026-08-26

### Fixed

**`SchedulerCheck` reported a healthy scheduler as down.**

The age of the heartbeat was rounded to a tenth of a minute *before* it was compared to the threshold, so an age of 57 seconds became `1.0` and tripped the one-minute default. The message it printed alongside the failure — "The last heartbeat from the scheduler was 1 minutes ago" — was that same rounded number, which made the report look like it was measuring something it was not.

That one-minute default could not be met in the first place. `ok:scheduler-heartbeat` belongs on the schedule every minute, so a healthy heartbeat is already up to a minute old by the time the check reads it, and a scheduler run that starts a few seconds late pushes it past the line.

Three changes:

- The unrounded age decides the verdict, compared exclusively (`>`) rather than inclusively, matching what `QueueCheck` already did.
- The default `maxHeartbeatTimeout` is now **2** minutes, which forgives one missed heartbeat and not a second. Installations that set their own timeout are unaffected.
- Ages under a minute are reported in seconds ("33 seconds ago") instead of being rounded into a misleading minute count.

A heartbeat timestamped in the future — a clock stepped back, or a writer running slightly ahead of the reader — now reads as an age of nought. The age is subtracted from the timestamp directly rather than via `diffInSeconds()`, whose sign convention differs between Carbon 2 and Carbon 3.

### Added

- `SchedulerCheck::getMaxHeartbeatTimeout()`.
- Test coverage for `SchedulerCheck`, which had none.

**Full Changelog**: https://github.com/backstagephp/laravel-ok/compare/v1.0.1...v1.1.0
