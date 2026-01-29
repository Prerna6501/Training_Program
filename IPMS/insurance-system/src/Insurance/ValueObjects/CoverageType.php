<?php

declare(strict_types=1);

namespace Insurance\ValueObjects;

/**
 * Immutable coverage type with limits and deductibles
 */
final class CoverageType
{
    private string $name;
    private Money $limit;
    private Money $deductible;
    private string $description;

    public function __construct(
        string $name,
        Money $limit,
        Money $deductible,
        string $description = ''
    ) {
        if (empty($name)) {
            throw new \InvalidArgumentException('Coverage name cannot be empty');
        }

        $this->name = $name;
        $this->limit = $limit;
        $this->deductible = $deductible;
        $this->description = $description;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLimit(): Money
    {
        return $this->limit;
    }

    public function getDeductible(): Money
    {
        return $this->deductible;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCoverageAmount(): Money
    {
        return $this->limit->subtract($this->deductible);
    }

    public function equals(CoverageType $other): bool
    {
        return $this->name === $other->name
            && $this->limit->isEqual($other->limit)
            && $this->deductible->isEqual($other->deductible);
    }

    public function __toString(): string
    {
        return sprintf(
            '%s (Limit: %s, Deductible: %s)',
            $this->name,
            $this->limit->format(),
            $this->deductible->format()
        );
    }
}
