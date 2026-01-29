<?php

declare(strict_types=1);

namespace Insurance\ValueObjects;

/**
 * Risk assessment with score calculation and weighted factors
 */
final class RiskAssessment
{
    private float $baseScore = 1.0;
    private array $factors = [];
    private float $minScore = 0.5;
    private float $maxScore = 2.0;

    /**
     * @param array<string, float> $factors Risk factors with weights
     */
    public function __construct(array $factors = [])
    {
        foreach ($factors as $name => $weight) {
            $this->addFactor($name, $weight);
        }
    }

    public function addFactor(string $name, float $weight): void
    {
        // Allow negative weights (for improvements/reductions)
        // No range restrictions - factors are applied multiplicatively
        $this->factors[$name] = $weight;
    }

    public function removeFactor(string $name): void
    {
        unset($this->factors[$name]);
    }

    public function getFactor(string $name): ?float
    {
        return $this->factors[$name] ?? null;
    }

    /**
     * Calculate overall risk score based on weighted factors
     */
    public function calculateScore(): float
    {
        $totalScore = $this->baseScore;

        foreach ($this->factors as $weight) {
            $totalScore *= (1 + $weight);
        }

        // Clamp score between min and max
        return max($this->minScore, min($this->maxScore, $totalScore));
    }

    public function setScoreBounds(float $min, float $max): void
    {
        if ($min < 0 || $max < 0 || $min > $max) {
            throw new \InvalidArgumentException('Invalid score bounds');
        }
        $this->minScore = $min;
        $this->maxScore = $max;
    }

    public function isHighRisk(): bool
    {
        return $this->calculateScore() > 1.3;
    }

    public function isLowRisk(): bool
    {
        return $this->calculateScore() < 0.85;
    }

    public function getAllFactors(): array
    {
        return $this->factors;
    }

    public function __toString(): string
    {
        return sprintf('Risk Score: %.2f', $this->calculateScore());
    }
}
