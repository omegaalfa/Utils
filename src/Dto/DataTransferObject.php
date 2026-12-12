<?php

declare(strict_types=1);

namespace Omegaalfa\Utils\Dto;

use JsonSerializable;
use ReflectionObject;

/**
 * Lightweight base for readonly DTOs reconstructed through constructor arguments.
 */
abstract readonly class DataTransferObject implements JsonSerializable
{
    /**
     * Constructs a DTO using native named-argument binding, without filtering keys.
     * Constructor defaults and native Error/TypeError/ArgumentCountError apply.
     * A variadic constructor may accept otherwise unknown names.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): static
    {
        /** @phpstan-ignore new.static */
        return new static(...$data);
    }

    /**
     * Returns initialized non-static properties visible to ReflectionObject.
     * Includes private properties of the concrete class and inherited protected
     * and public properties; ancestor-private properties are not returned.
     * Export is shallow and is not a safe boundary for secrets.
     *
     * @return array<string, mixed>
     * @throws \ReflectionException
     */
    public function toArray(): array
    {
        $data = [];
        foreach (new ReflectionObject($this)->getProperties() as $property) {
            if ($property->isStatic() || !$property->isInitialized($this)) {
                continue;
            }

            $data[$property->getName()] = $property->getValue($this);
        }

        return $data;
    }

    /**
     * Reconstructs through the constructor with exported values plus changes.
     * Exported keys must match constructor parameters; derived properties can
     * cause native Error and omitted ancestor-private values can cause missing
     * arguments. State outside constructor initialization is not cloned.
     * Native binding/type exceptions propagate unchanged.
     *
     * @param array<string, mixed> $changes
     * @throws \ReflectionException
     */
    public function with(array $changes): static
    {
        /** @phpstan-ignore new.static */
        return new static(...array_replace($this->toArray(), $changes));
    }

    /**
     * Uses the same shallow export and visibility rules as toArray().
     *
     * @return array<string, mixed>
     * @throws \ReflectionException
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
