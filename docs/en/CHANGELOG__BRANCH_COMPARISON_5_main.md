# Breaking changes: 5 -> main

Compared: `5` (e7c5fec) -> `main` (fdf84ac), generated 2026-12-07.

## Summary

The `main` branch requires Silverstripe framework ^6.3.10 and the three build tasks are rewritten as Symfony-console style tasks. This changes how they are run, which options they accept and how they output results.

## Breaking changes

### PHP

- `PruneAllVersionedRecords`, `PruneAllVersionedRecordsBasic` and `PruneAllVersionedRecordsReviewTemplates`: `run($request)` is replaced by `protected execute(InputInterface $input, PolyOutput $output): int`. Code that called `->run($request)` directly or overrode `run()` will break. Migrate to `execute()` (or run the task via `sake`).
- The same three tasks: the config static `$segment` is removed and replaced by `protected static string $commandName` (`prune-all-versioned-records`, `prune-all-versioned-records-sitetree-basic`, `prune-all-versioned-records-review-templates`). Any config overriding `segment` no longer works. Tasks are now run with `sake tasks:<commandName>`, not `/dev/tasks/<segment>`.
- The tasks' `$title` is now typed `protected string`, and `$description` is now `protected static string`. Subclasses that redeclare these untyped or non-static will cause fatal errors.
- `PruneAllVersionedRecordsBasic::getDescription()` is removed. The description is now static text. The settings are now exposed as CLI options.
- `PruneAllVersionedRecordsBasic`: the private config statics (`batch_size`, `max_batches`, `keep_versions`, `delete_older_than_strtotime_phrase`, `exclude_base_classes`) now have type declarations. YAML values of the wrong type may fail. New `protected PolyOutput $polyOutput` property.
- `PruningTemplatesTemplate`: the `$object` property is now declared via constructor promotion. It stays `protected`, but it is now untyped and the docblock is gone. The private constants are now typed (`const int`, `const array`), which needs PHP 8.3+. Subclasses with their own `$object` declaration may conflict (unconfirmed).
- `Api\RunForOneObject`: unused import of `OnlyLastOnes` removed. This is not an API change. Code is now written for PHP 8.4 (`new X()->method()` without parentheses), so PHP 8.4+ is required (see Composer).

### Templates / Database

Nothing found.

### Configuration

- Task parameters are no longer read from URL/request variables. They are now CLI options:
  - `PruneAllVersionedRecords`: `--dry` / `-d`, `--limit` / `-l`. `verbose` now uses sake's `-v`.
  - `PruneAllVersionedRecordsBasic`: `--batch_size`, `--max_batches`, `--keep_versions`.
  - Scripts or cron jobs using `?dry=1&limit=...` or `/dev/tasks/...` URLs must be updated.
- Behaviour changes in the tasks:
  - `PruneAllVersionedRecords` can now only run a dry run in the browser. Real runs are CLI-only and return failure otherwise.
  - Output now goes through `PolyOutput` instead of `DB::alteration_message` (no HTML or coloured markup).
  - `batch_size` is clamped to at least 1 and `max_batches` to at least 0.

### Composer

- `silverstripe/framework` constraint changes from `^4.0 || ^5.0` to `^6.3.10`. Silverstripe 4 and 5 sites can no longer install this branch. Upgrade to Silverstripe 6 (which also needs a newer PHP, 8.3+ and in practice 8.4 for the syntax used here).
