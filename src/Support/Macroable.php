<?php

namespace Xaamin\MailBounce\Support;

use BadMethodCallException;
use Closure;
use ReflectionClass;
use ReflectionMethod;

/**
 * Laravel style macros: register methods at runtime.
 *
 *     Result::macro('isGmail', fn () => str_ends_with($this->recipient(), '@gmail.com'));
 */
trait Macroable
{
    /**
     * @var array<string, callable>
     */
    protected static array $macros = [];

    public static function macro(string $name, callable $macro): void
    {
        static::$macros[$name] = $macro;
    }

    /**
     * Registers every public and protected method of $mixin as a macro. Each
     * method must return the closure to register.
     */
    public static function mixin(object $mixin, bool $replace = true): void
    {
        $methods = (new ReflectionClass($mixin))->getMethods(
            ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED
        );

        foreach ($methods as $method) {
            if ($replace || ! static::hasMacro($method->name)) {
                $method->setAccessible(true);
                static::macro($method->name, $method->invoke($mixin));
            }
        }
    }

    public static function hasMacro(string $name): bool
    {
        return isset(static::$macros[$name]);
    }

    public static function flushMacros(): void
    {
        static::$macros = [];
    }

    /**
     * @param array<int, mixed> $parameters
     */
    public static function __callStatic(string $method, array $parameters): mixed
    {
        $macro = static::macroOrFail($method);

        if ($macro instanceof Closure) {
            $macro = Closure::bind($macro, null, static::class);
        }

        return $macro(...$parameters);
    }

    /**
     * @param array<int, mixed> $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        $macro = static::macroOrFail($method);

        if ($macro instanceof Closure) {
            $macro = $macro->bindTo($this, static::class);
        }

        return $macro(...$parameters);
    }

    private static function macroOrFail(string $method): callable
    {
        if (! static::hasMacro($method)) {
            throw new BadMethodCallException(sprintf('Method %s::%s does not exist.', static::class, $method));
        }

        return static::$macros[$method];
    }
}
