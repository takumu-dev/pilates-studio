<?php

declare(strict_types=1);

namespace Tests\PhpStan;

use Illuminate\Database\Connection;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\ClosureType;
use PHPStan\Type\DynamicStaticMethodThrowTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use RuntimeException;

/**
 * DB::transaction() throws what its function throws. Without this, PHPStan does not see a refusal
 * inside a transaction, and @throws can be missing.
 */
final class TransactionThrowType implements DynamicStaticMethodThrowTypeExtension
{
    #[\Override]
    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'transaction'
                    && $methodReflection->getDeclaringClass()->is(Connection::class);
    }

    #[\Override]
    public function getThrowTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): Type {
        // The errors of the database.
        $thrown = [new ObjectType(RuntimeException::class)];
        $callback = $methodCall->args[0] ?? null;
        $type = $callback instanceof Arg ? $scope->getType($callback->value) : null;

        if ($type instanceof ClosureType) {
            foreach ($type->getThrowPoints() as $point) {
                // @phpstan-ignore phpstanApi.method (composer.lock keeps the version of PHPStan)
                if ($point->isExplicit()) {
                    // @phpstan-ignore phpstanApi.method (composer.lock keeps the version of PHPStan)
                    $thrown[] = $point->getType();
                }
            }
        }

        return TypeCombinator::union(...$thrown);
    }
}
