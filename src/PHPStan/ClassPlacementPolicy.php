<?php declare(strict_types=1);

namespace StrictPhp\Conventions\PHPStan;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;

/**
 * Keep class names, file names, and namespace paths consistent.
 * Check that class suffixes match their role and location in the application.
 */
final readonly class ClassPlacementPolicy
{
    public const array NamespaceBySuffix = [
        'Action' => [['Actions']],
        'Service' => [['Services']],
        'Factory' => [['Factories']],
        'Builder' => [['Queries', 'Builders'], ['Builders']],
        'Entity' => [['Entities']],
        'Query' => [['Queries']],
        'Transformer' => [['Transformers']],
    ];

    /**
     * @param array<string> $applicationNamespaces
     * @param array<string> $excludedClasses Fully qualified class names.
     * @param array<string> $excludedNamespaces Namespace prefixes.
     * @param array<string, list<list<string>>> $namespaceBySuffix Suffix to allowed relative namespace paths.
     * @param list<ClassPlacementExtension> $extensions Additional package placement allowances.
     */
    public function __construct(
        private array $applicationNamespaces = ['App\\'],
        private array $excludedClasses = [],
        private array $excludedNamespaces = [],
        private array $namespaceBySuffix = self::NamespaceBySuffix,
        private bool $enabled = true,
        private array $extensions = [],
    ) {
    }

    /**
     * @return list<ClassConventionViolation>
     */
    public function check(Class_ $node, string $file): array
    {
        if ($this->enabled === false) {
            return [];
        }

        if (! $node->namespacedName instanceof Name) {
            return [];
        }

        $className = $node->namespacedName->toString();
        $applicationPrefix = $this->matchingApplicationNamespacePrefix($className, $this->applicationNamespaces);

        if ($applicationPrefix === null || in_array($className, $this->excludedClasses, true)) {
            return [];
        }

        foreach ($this->excludedNamespaces as $excludedNamespace) {
            $prefix = rtrim($excludedNamespace, '\\') . '\\';

            if (str_starts_with($className, $prefix)) {
                return [];
            }
        }

        $separator = strrpos($className, '\\');

        if ($separator === false) {
            return [];
        }

        $namespace = substr($className, 0, $separator);
        $shortName = substr($className, $separator + 1);
        $relativeNamespace = substr($namespace, strlen($applicationPrefix));
        $actualSegments = $relativeNamespace === '' ? [] : explode('\\', $relativeNamespace);

        // Keep class names and file names aligned for ordinary named classes.
        if (basename($file, '.php') !== $shortName) {
            return [
                new ClassConventionViolation(sprintf('Class %s must be declared in a file named %s.php.', $shortName, $shortName), 'strictphp.naming.classFileName', $node->getStartLine(), $className),
            ];
        }

        if ($node->isAbstract() && ! in_array('Entities', $actualSegments, true) && ! str_ends_with($shortName, 'Entity')) {
            return [];
        }

        if ($actualSegments !== [] && str_ends_with(str_replace('\\', '/', dirname($file)) . '/', '/' . implode('/', $actualSegments) . '/') === false) {
            return [new ClassConventionViolation('The file directory must match the declared namespace ' . $namespace . '.', 'strictphp.naming.namespacePath', $node->getStartLine(), $className)];
        }

        // Conversion names describe their source and target, not a DTO's role.
        if (in_array('Transformers', $actualSegments, true) && preg_match('/^.+To[A-Z]/', $shortName) === 1) {
            return [];
        }

        return $this->checkSuffix($applicationPrefix, $actualSegments, $shortName, $node->getStartLine());
    }

    /**
     * @param list<string> $actualSegments
     * @return list<ClassConventionViolation>
     */
    public function checkSuffix(string $applicationPrefix, array $actualSegments, string $shortName, int $line): array
    {
        foreach ($this->namespaceBySuffix as $suffix => $allowedPaths) {
            if (str_ends_with($shortName, $suffix) === false) {
                continue;
            }

            $additionalPaths = [];

            foreach ($this->extensions as $extension) {
                foreach ($extension->getAllowedNamespacePaths($suffix) as $path) {
                    $additionalPaths[] = $path;

                    if ($this->containsPath($actualSegments, $path)) {
                        return [];
                    }
                }
            }

            foreach ($allowedPaths as $path) {
                if ($this->containsPath($actualSegments, $path)) {
                    return [];
                }
            }

            $expected = array_map(
                static fn (array $path): string => $path === [] ? '<application/domain root>' : implode('\\', $path),
                [...$allowedPaths, ...$additionalPaths],
            );

            return [
                new ClassConventionViolation(sprintf(
                    'Class %s must be placed in %s because its name ends with "%s".',
                    $shortName,
                    implode(' or ', $expected),
                    $suffix,
                ), 'strictphp.naming.classPlacement', $line, $this->placementTarget($applicationPrefix, $actualSegments, $shortName, [...$allowedPaths, ...$additionalPaths])),
            ];
        }

        // Extension paths allow other classes in the same folder.
        foreach ($this->namespaceBySuffix as $suffix => $paths) {
            foreach ($paths as $path) {
                if ($path === []) {
                    continue;
                }

                if ($suffix === 'Query' && in_array('Builders', $actualSegments, true)) {
                    continue;
                }

                if ($this->containsPath($actualSegments, $path) && str_ends_with($shortName, $suffix) === false) {
                    return [
                        new ClassConventionViolation(sprintf(
                            'Class %s in namespace segment %s must end with "%s".' . ($suffix === 'Transformer' ? ' Alternatively, use a SourceToTarget conversion name.' : ''),
                            $shortName,
                            implode('\\', $path),
                            $suffix,
                        ), 'strictphp.naming.classPlacement', $line, $applicationPrefix . implode('\\', [...$actualSegments, $shortName . $suffix])),
                    ];
                }
            }
        }

        return [];
    }

    /**
     * @param list<string> $segments
     * @param list<list<string>> $paths
     */
    private function placementTarget(string $prefix, array $segments, string $shortName, array $paths): ?string
    {
        if (count($paths) !== 1 || $paths[0] === [] || in_array('*', $paths[0], true)) {
            return null;
        }

        $domain = [];
        $roles = [];
        foreach ($this->namespaceBySuffix as $allowed) {
            foreach ($allowed as $path) {
                if ($path !== []) {
                    $roles[] = $path[0];
                }
            }
        }

        foreach ($segments as $segment) {
            if (in_array($segment, $roles, true)) {
                break;
            }

            $domain[] = $segment;
        }

        return $prefix . implode('\\', [...$domain, ...$paths[0], $shortName]);
    }

    /**
     * @param list<string> $actual
     * @param list<string> $expected
     */
    private function containsPath(array $actual, array $expected): bool
    {
        if ($expected === []) {
            return $actual === [];
        }

        for ($index = 0; $index <= count($actual) - count($expected); $index++) {
            $matches = true;

            foreach ($expected as $offset => $segment) {
                if ($segment !== '*' && $actual[$index + $offset] !== $segment) {
                    $matches = false;

                    break;
                }
            }

            if ($matches) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string> $applicationNamespaces
     */
    private function matchingApplicationNamespacePrefix(string $className, array $applicationNamespaces): ?string
    {
        foreach ($applicationNamespaces as $applicationNamespace) {
            $prefix = rtrim($applicationNamespace, '\\') . '\\';

            if (str_starts_with($className, $prefix)) {
                return $prefix;
            }
        }

        return null;
    }
}
