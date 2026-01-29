<?php

declare(strict_types=1);

namespace Insurance\Policies;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\CoverageType;
use DateTimeImmutable;

/**
 * Health Insurance Policy
 */
class HealthPolicy extends AbstractPolicy
{
    private array $healthData = [];

    public function __construct(
        string $policyNumber,
        array $customer,
        array $healthData,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        Money $premium
    ) {
        parent::__construct($policyNumber, $customer, $startDate, $endDate, $premium, 'HEALTH');
        $this->healthData = $healthData;
    }

    public function getHealthData(): array
    {
        return $this->healthData;
    }

    public function calculatePremium(array $policyData): Money
    {
        $age = (int) ($policyData['age'] ?? 30);
        $coverageAmount = (float) ($policyData['coverage_amount'] ?? 1000000);  // ₹10 lakhs default
        $familySize = (int) ($policyData['family_size'] ?? 1);

        // Base premium per ₹1000 coverage (₹4 per 1000)
        $basePerThousand = $coverageAmount / 1000 * 4;

        // Age adjustment
        if ($age < 30) {
            $ageMultiplier = 0.8;
        } elseif ($age < 45) {
            $ageMultiplier = 1.0;
        } elseif ($age < 60) {
            $ageMultiplier = 1.3;
        } else {
            $ageMultiplier = 1.6;
        }

        // Family size adjustment
        $familyMultiplier = 1 + ($familySize * 0.15);

        $totalPremium = $basePerThousand * $ageMultiplier * $familyMultiplier;

        return new Money(round($totalPremium, 2));
    }

    public function validateCoverage(): array
    {
        $errors = [];

        if (empty($this->healthData['age'])) {
            $errors[] = 'Age is required';
        } else {
            $age = (int) $this->healthData['age'];
            if ($age < 18 || $age > 75) {
                $errors[] = 'Age must be between 18 and 75 for health insurance';
            }
        }

        if (empty($this->healthData['coverage_amount'])) {
            $errors[] = 'Coverage amount is required';
        }

        if (empty($this->healthData['family_size'])) {
            $errors[] = 'Family size is required';
        }

        return $errors;
    }

    public function getDetails(): array
    {
        return [
            'policy_number' => $this->policyNumber,
            'type' => $this->policyType,
            'status' => $this->status->getValue(),
            'customer' => $this->customer,
            'health_info' => $this->healthData,
            'premium' => $this->premium->format(),
            'start_date' => $this->startDate->format('Y-m-d'),
            'end_date' => $this->endDate->format('Y-m-d'),
            'risk_score' => $this->riskAssessment->calculateScore(),
        ];
    }
}
