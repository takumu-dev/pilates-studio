<?php

declare(strict_types=1);

namespace Tests\PhpStan;

use Illuminate\Support\Str;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\ClassNameUsageLocation;
use PHPStan\Rules\RestrictedUsage\RestrictedClassNameUsageExtension;
use PHPStan\Rules\RestrictedUsage\RestrictedUsage;

/**
 * Only the folders Actions, Queries and Data of a module are public. Other code cannot name a
 * different class of the module, and the public classes cannot give one away.
 */
final class ModuleLimits implements RestrictedClassNameUsageExtension
{
    private const array PUBLIC_FOLDERS = ['Actions', 'Queries', 'Data'];

    #[\Override]
    public function isRestrictedClassNameUsage(
        ClassReflection $classReflection,
        Scope $scope,
        ClassNameUsageLocation $location,
    ): ?RestrictedUsage {
        [$module, $folder] = $this->place($classReflection->getName());

        if ($module === null || in_array($folder, self::PUBLIC_FOLDERS, true)) {
            return null;
        }

        $class = $classReflection->getDisplayName();

        if ($this->moduleOf($scope) !== $module) {
            return RestrictedUsage::create(
                "{$class} is private to the module {$module}.",
                'module.private',
                "Use an action, a query or a data class of {$module}.",
            );
        }

        [, $ownFolder] = $this->place($scope->getClassReflection()?->getName() ?? '');

        if (in_array($ownFolder, self::PUBLIC_FOLDERS, true) && $this->isPublic($location)) {
            return RestrictedUsage::create(
                "{$class} is private to the module {$module}, but this public class shows it.",
                'module.exposed',
                'Take and return data classes and simple values.',
            );
        }

        return null;
    }

    /**
     * @return array{string|null, string|null} the module and its folder
     */
    private function place(string $class): array
    {
        return preg_match('~^App\\\\Modules\\\\(\w+)\\\\(\w+)~', $class, $match) === 1
            ? [$match[1], $match[2]]
            : [null, null];
    }

    /**
     * The routes, the factories and the demo data of a module are outside its folder.
     */
    private function moduleOf(Scope $scope): ?string
    {
        if (preg_match('~/routes/modules/([\w-]+)\.php$~', $scope->getFile(), $match) === 1) {
            return Str::studly($match[1]);
        }

        if (preg_match('~/database/seeders/Modules/(\w+)Seeder\.php$~', $scope->getFile(), $match) === 1) {
            return $match[1];
        }

        return preg_match('~^(?:App|Database\\\\Factories)\\\\Modules\\\\(\w+)~', $scope->getNamespace() ?? '', $match) === 1
            ? $match[1]
            : null;
    }

    private function isPublic(ClassNameUsageLocation $location): bool
    {
        return match ($location->value) {
            ClassNameUsageLocation::PARAMETER_TYPE,
            ClassNameUsageLocation::RETURN_TYPE => $location->getMethod()?->isPublic() === true
                && $location->getMethod()->getName() !== '__construct',
            ClassNameUsageLocation::PROPERTY_TYPE => $location->getProperty()?->isPublic() === true,
            default => false,
        };
    }
}
