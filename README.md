# Silverstripe Version Pruner module


[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-version-pruner.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-version-pruner)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-version-pruner/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-version-pruner/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-version-pruner/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-version-pruner?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/version-pruner/version)](https://packagist.org/packages/sunnysideup/version-pruner)
[![License](https://poser.pugx.org/sunnysideup/version-pruner/license)](https://packagist.org/packages/sunnysideup/version-pruner)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/version-pruner/d/monthly)](https://packagist.org/packages/sunnysideup/version-pruner)

## tl;dr

### Clean orphaned subclass versions before a database build

Silverstripe's database build cleans subclass version rows whose `RecordID` and
`Version` have no match in the base versions table. A large number of orphans
can exceed the database's prepared-statement limit. This separate task performs
the same comparison in batches without pruning valid version history:

```shell
vendor/bin/sake tasks:clean-versioned-orphans --dry --flush
vendor/bin/sake tasks:clean-versioned-orphans
vendor/bin/sake db:build --flush
```

Run the dry run first and review the counts. The deletion is permanent: back up
the database before running it. Run from the CLI with writes to versioned data
paused; rerun the task if interrupted. `--batch-size=1000` controls rows per
batch (1–10000); the default is 1000 and can be changed through the task's
`batch_size` config. The task respects `versioned_orphans_disabled` and checks
configured versionable extension suffixes. It refuses to delete anything if an
existing child versions table has no corresponding base versions table.
Deploy this module version before running the task, then rebuild the database.
The first command flushes Silverstripe's manifests so the new task is discovered;
it also invokes the site's normal flush hooks. Check their effects before use.

### how it works

There is a [build task](https://github.com/sunnysideup/silverstripe-version-pruner/blob/master/src/Tasks/PruneAllVersionedRecords.php) that runs through all the versioned classes in your database.

For each versioned class (e.g. `SiteTree`, `File`, etc...), it takes up to 500 random records (extend build task to change that).

For each of these random records, it passes it to the [RunForOneObject](https://github.com/sunnysideup/silverstripe-version-pruner/blob/master/src/Api/RunForOneObject.php) runner class.

This runner can be configured using static variables (see [yml example file](https://github.com/sunnysideup/silverstripe-version-pruner/blob/master/_config/version-pruner.yml.example)) to determine what pruners run for what class.

By default, a [few pruners](https://github.com/sunnysideup/silverstripe-version-pruner/tree/master/src/PruningTemplates) have been included and set up for classes like SiteTree and File.  For any class, you can combine them as you see fit. The [default pruner class](https://github.com/sunnysideup/silverstripe-version-pruner/blob/master/src/PruningTemplates/BasedOnTimeScale.php) prunes based on time, similar to many backup programs:

_the further back in history you go, the more versions are pruned - e.g. we keep one every two hours for the last 24 hours, and one for every year once you go a lot further back in time._


### how to run

Run all the pruning in one go using this command on the command line:

```shell
vendor/bin/sake dev/tasks/prune-all-versioned-records
```
You can run this task every night or whatever works for you. A cron job or similar is recommended.


**OR** browse to (not recommended):

```
http://www.mysite.com.nz/dev/tasks/prune-all-versioned-records
```

### how to review templates
```shell
vendor/bin/sake dev/tasks/prune-all-versioned-records-review-templates
```

### how to do a dry run
```shell
vendor/bin/sake dev/tasks/prune-all-versioned-records verbose=1 dry=1 limit=5
```


### how to configure

see [example](https://github.com/sunnysideup/silverstripe-version-pruner/blob/master/_config/version-pruner.yml.example)


### how to customise

You can set up your own pruner templates based on the ones provided [here](https://github.com/sunnysideup/silverstripe-version-pruner/tree/master/src/PruningTemplates).


### acknowledgement

Many thanks for Ralph: https://github.com/axllent/silverstripe-version-truncator/ - for providing a lot of the base code for this module.

## Requirements



See [composer.json](composer.json) for details


### Suggested Modules



See [composer.json](composer.json) for details


## Installation


```
composer require sunnysideup/version-pruner
```

### Configuration



In the `_config` folder you will find the `version-pruner.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

  1. copy these `version-pruner.yml.example` files into your
`app/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
  2. remove the .example extension,
  3. delete the lines you do not care about, and
  4. adjust the configurations that you would like to use.


## Contributing



We welcome any contributions. See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance



You can pay us to create an improved / adapted version of this module for your own projects.  Please contact us if you like to find out more: [www.sunnysideup.co.nz](http://www.sunnysideup.co.nz).  For exmaple, we can write tests for this module.  

## Author



Sunny Side Up Ltd.


## Care to see more modules?

To find other modules, please visit [ssmods.com](http://ssmods.com/).
