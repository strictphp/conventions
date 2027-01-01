<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Configuration\Deprecation\Contract\DeprecatedInterface;
use StrictPhp\Conventions\Rector\Renaming\CarbonCreateToCreateStrictRector;

// Rector 2.8 still applies these rules. Newer versions warn if we skip deprecated rules.
$excludedRules = array_filter([
    'Rector\CodingStyle\Rector\Stmt\NewlineAfterStatementRector',
    'Rector\CodingStyle\Rector\ClassLike\NewlineBetweenClassLikeStmtsRector',
    'Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector',
], static fn (string $rule): bool => class_exists($rule) && ! in_array(DeprecatedInterface::class, class_implements($rule) ?: [], true));

return RectorConfig::configure()
    ->withPhpSets()
    ->withPreparedSets(codeQuality: true, codingStyle: true)
    ->withImportNames()
    ->withRules([
        CarbonCreateToCreateStrictRector::class,
    ])
    ->withSkip(array_values($excludedRules));
