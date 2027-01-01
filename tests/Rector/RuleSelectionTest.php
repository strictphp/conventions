<?php declare(strict_types=1);

namespace StrictPhp\ConventionsTests\Rector;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * Check the selected transformations across supported Rector releases.
 */
final class RuleSelectionTest extends TestCase
{
    public function testLegacyRulesStayInactiveWithoutDeprecationWarnings(): void
    {
        $command = new Process([
            PHP_BINARY, 'vendor/bin/rector', 'list-rules', '--output-format=json',
        ], dirname(__DIR__, 2));
        $command->mustRun();
        self::assertStringNotContainsString('deprecated', $command->getErrorOutput());
        $rules = json_decode($command->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($rules);
        self::assertIsArray($rules['rectors']);
        self::assertNotEmpty($rules['rectors']);

        foreach ($rules['rectors'] as $rule) {
            self::assertIsString($rule);
            self::assertDoesNotMatchRegularExpression(
                '/(NewlineAfterStatement|NewlineBetweenClassLikeStmts|LocallyCalledStaticMethodToNonStatic)Rector$/',
                $rule,
            );
        }
    }
}
