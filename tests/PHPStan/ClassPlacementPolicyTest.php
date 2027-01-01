<?php declare(strict_types=1);

namespace StrictPhp\ConventionsTests\PHPStan;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PHPUnit\Framework\TestCase;
use StrictPhp\Conventions\PHPStan\ClassPlacementExtension;
use StrictPhp\Conventions\PHPStan\ClassPlacementPolicy;

/**
 * Verify placement and package allowances without loading a framework.
 */
final class ClassPlacementPolicyTest extends TestCase
{
    public function testFileNamespaceAndSuffixChecks(): void
    {
        $policy = new ClassPlacementPolicy();
        $node = new Class_('OrderEntity');
        $node->namespacedName = new Name('App\Order\OrderEntity');
        self::assertSame('strictphp.naming.classFileName', $policy->check($node, 'Order/Other.php')[0]->identifier);
        self::assertSame('strictphp.naming.namespacePath', $policy->check($node, 'src/Other/OrderEntity.php')[0]->identifier);
        $failure = $policy->check($node, 'src/Order/OrderEntity.php')[0];
        self::assertSame('strictphp.naming.classPlacement', $failure->identifier);
        self::assertSame('App\Order\Entities\OrderEntity', $failure->expectedClass);
        self::assertSame([], (new ClassPlacementPolicy(excludedNamespaces: ['App\Order']))->check($node, 'Other.php'));
        self::assertSame([], (new ClassPlacementPolicy(applicationNamespaces: ['Library']))->check($node, 'Other.php'));
        $node->namespacedName = new Name('App\Order\Entities\Order');
        self::assertSame('App\Order\Entities\OrderEntity', $policy->check($node, 'src/Order/Entities/Order.php')[0]->expectedClass);
    }

    public function testPackagePathsOnlyAllowTheRequestedSuffix(): void
    {
        $extension = new class() implements ClassPlacementExtension {
            public function getAllowedNamespacePaths(string $suffix): array
            {
                return $suffix === 'Entity' ? [['Endpoints', '*']] : [];
            }
        };
        $policy = new ClassPlacementPolicy(extensions: [$extension]);
        self::assertSame([], $policy->checkSuffix('App\\', ['Endpoints', 'Orders'], 'OrderEntity', 1));
        self::assertSame([], $policy->checkSuffix('App\\', ['Endpoints', 'Orders'], 'OrderResponse', 1));
        self::assertCount(1, $policy->checkSuffix('App\\', ['Endpoints', 'Orders'], 'OrderService', 1));
        self::assertNull($policy->checkSuffix('App\\', ['Endpoints'], 'OrderEntity', 1)[0]->expectedClass);
    }
}
