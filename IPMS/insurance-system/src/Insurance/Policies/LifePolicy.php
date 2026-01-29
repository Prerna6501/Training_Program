<?php

declare(strict_types=1);

namespace Insurance\Policies;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\CoverageType;
use DateTimeImmutable;

/**
 * Life Insurance Policy
 */
class LifePolicy extends AbstractPolicy
{
    private array $lifeData = [];

    public function __construct(
        string $policyNumber,
        array $customer,
        array $lifeData,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        Money $premium
    ) {
        parent::__construct($policyNumber, $customer, $startDate, $endDate, $premium, 'LIFE');
        $this->lifeData = $lifeData;
    }

    public function getLifeData(): array
    {
        return $this->lifeData;
    }

    public function calculatePremium(array $policyData): Money
    {
        $age = (int) ($policyData['age'] ?? 35);
        $sumAssured = (float) ($policyData['sum_assured'] ?? 5000000);  // ₹50 lakhs default
        $term = (int) ($policyData['term'] ?? 20);

        // Base: ₹2.50 per ₹1000 coverage for INR
        $premium = ($sumAssured / 1000) * 2.5;

        // Adjust by age
        $premium *= match (true) {
            $age < 30 => 0.7,      // Young: 30% discount
            $age < 45 => 1.0,      // Middle: standard
            $age < 55 => 1.4,      // Older: 40% increase
            default => 2.0         // Senior: double
        };

        // Adjust by term length
        $premium *= match (true) {
            $term <= 10 => 1.2,    // Short: 20% increase
            $term <= 20 => 1.0,    // Standard: no change
            default => 0.9         // Long: 10% discount
        };

        return new Money(round($premium, 2));
    }

    public function validateCoverage(): array
    {
        $errors = [];
        $age = (int) ($this->lifeData['age'] ?? 0);
        $sumAssured = (float) ($this->lifeData['sum_assured'] ?? 0);

        // Validate age
        if (empty($this->lifeData['age'])) {
            $errors[] = 'Age is required';
        } elseif ($age < 18 || $age > 70) {
            $errors[] = 'Age must be between 18 and 70 for life insurance';
        }

        // Validate sum assured
        if (empty($this->lifeData['sum_assured'])) {
            $errors[] = 'Sum assured is required';
        } elseif ($sumAssured < 500000) {  // ₹5 lakhs minimum for INR
            $errors[] = 'Sum assured must be at least ₹5,00,000';
        } elseif ($sumAssured > 100000000) {  // ₹1 crore maximum for standard underwriting
            $errors[] = 'Medical underwriting required for amounts exceeding ₹1,00,00,000';
        }

        // Validate term
        if (empty($this->lifeData['term'])) {
            $errors[] = 'Policy term is required';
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
            'life_info' => $this->lifeData,
            'premium' => $this->premium->format(),
            'start_date' => $this->startDate->format('Y-m-d'),
            'end_date' => $this->endDate->format('Y-m-d'),
            'risk_score' => $this->riskAssessment->calculateScore(),
        ];
    }
}
