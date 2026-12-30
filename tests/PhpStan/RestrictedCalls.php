<?php

declare(strict_types=1);

namespace Tests\PhpStan;

use DateTimeInterface;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\FunctionReflection;
use PHPStan\Rules\RestrictedUsage\RestrictedFunctionUsageExtension;
use PHPStan\Rules\RestrictedUsage\RestrictedMethodUsageExtension;
use PHPStan\Rules\RestrictedUsage\RestrictedUsage;

/**
 * Calls that go around a convention: a change of a table without its model, a day without a
 * location, and a column that rounds.
 */
final class RestrictedCalls implements RestrictedFunctionUsageExtension, RestrictedMethodUsageExtension
{
    private const array TABLE_METHODS = [
        'table', 'insert', 'update', 'delete', 'statement', 'affectingstatement', 'unprepared',
    ];

    private const array DAY_METHODS = [
        'today', 'tomorrow', 'yesterday', 'istoday', 'istomorrow', 'isyesterday', 'iscurrentday',
        'issameday', 'startofday', 'endofday', 'settimezone', 'shifttimezone', 'timezone', 'tz',
    ];

    #[\Override]
    public function isRestrictedMethodUsage(ExtendedMethodReflection $methodReflection, Scope $scope): ?RestrictedUsage
    {
        $class = $methodReflection->getDeclaringClass();
        $method = strtolower($methodReflection->getName());

        if (in_array($method, ['float', 'double'], true) && $class->is(Blueprint::class)) {
            return RestrictedUsage::create(
                'A column with a floating point number rounds its values.',
                'column.float',
                'Use a whole number.',
            );
        }

        if (! $this->isApplication($scope)) {
            return null;
        }

        if (in_array($method, self::TABLE_METHODS, true) && $this->isDatabase($class)) {
            return RestrictedUsage::create(
                "DB::{$methodReflection->getName()}() can reach the tables of all modules.",
                'module.table',
                'Use a model of the module.',
            );
        }

        return in_array($method, self::DAY_METHODS, true) && ($class->is(DateTimeInterface::class) || $class->is(Date::class))
            ? $this->day($methodReflection->getName(), $scope)
            : null;
    }

    #[\Override]
    public function isRestrictedFunctionUsage(FunctionReflection $functionReflection, Scope $scope): ?RestrictedUsage
    {
        return $functionReflection->getName() === 'today' && $this->isApplication($scope)
            ? $this->day('today', $scope)
            : null;
    }

    private function day(string $name, Scope $scope): ?RestrictedUsage
    {
        return str_starts_with($scope->getNamespace() ?? '', 'App\Modules\Places')
            ? null
            : RestrictedUsage::create(
                "{$name}() calculates a day or a local time without a location.",
                'day.withoutLocation',
                'Ask the module Places for the local day.',
            );
    }

    private function isApplication(Scope $scope): bool
    {
        return str_starts_with($scope->getNamespace() ?? '', 'App\\');
    }

    private function isDatabase(ClassReflection $class): bool
    {
        return $class->is(DB::class) || $class->is(DatabaseManager::class) || $class->is(Connection::class);
    }
}
