<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Doctrine\CodeQuality\Rector\Property\ColumnTypeToTypesConstantRector;
use Rector\Doctrine\Orm37\Rector\Attribute\DoctrineOrderByAttributeSortDirectionRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/assets',
        __DIR__.'/config',
        __DIR__.'/public',
        __DIR__.'/src',
    ])
    ->withPhpSets()
    ->withPreparedSets(codeQuality: true)
    ->withPreparedSets(typeDeclarations: true)
    ->withAttributesSets(symfony: true, doctrine: true)
    ->withRules([
        ColumnTypeToTypesConstantRector::class,
        DoctrineOrderByAttributeSortDirectionRector::class,
    ])
    ->withImportNames(importShortClasses: false)
    ->withPreparedSets(deadCode: true);
