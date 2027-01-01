<?php declare(strict_types=1);

namespace StrictPhp\ConventionsTests\Exception;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * Check the optional rules against a project that owns its exception hierarchy.
 */
final class CheckedExceptionsTest extends TestCase
{
    public function testOnlyMissingAndRedundantDeclarationsAreReported(): void
    {
        $root = dirname(__DIR__, 2);
        $directory = sys_get_temp_dir() . '/strictphp-exceptions-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory));
        $config = $directory . '/phpstan.neon';
        $example = $directory . '/example.php';

        try {
            $settings = <<<'NEON'
includes:
    - '%s/extension-exceptions.neon'
parameters:
    level: max
    exceptions:
        checkedExceptionClasses:
            - Example\RecoverableException
NEON;
            file_put_contents($config, sprintf($settings, $root));
            file_put_contents($example, <<<'CODE'
<?php
namespace Example;

abstract class RecoverableException extends \RuntimeException {}
final class DeliveryFailed extends RecoverableException {}

function missing(): void { throw new DeliveryFailed(); }

/** @throws DeliveryFailed */
function redundant(): void {}

/** @throws DeliveryFailed */
function declared(): void { throw new DeliveryFailed(); }

function unchecked(): void { throw new \LogicException(); }
CODE);
            $analysis = new Process([
                PHP_BINARY, 'vendor/bin/phpstan', 'analyse', '--no-progress', '--error-format=json',
                '--configuration', $config, $example,
            ], $root);
            self::assertSame(1, $analysis->run(), $analysis->getErrorOutput());
            $result = json_decode($analysis->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            self::assertIsArray($result);
            self::assertIsArray($result['totals']);
            self::assertSame(2, $result['totals']['file_errors'], $analysis->getOutput());
            self::assertStringContainsString('missingType.checkedException', $analysis->getOutput());
            self::assertStringContainsString('throws.unusedType', $analysis->getOutput());
        } finally {
            unlink($example);
            unlink($config);
            rmdir($directory);
        }
    }
}
