<?php

declare(strict_types=1);

namespace Insurance\Calculators;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\RiskAssessment;

/**
 * Premium calculator for Health Insurance
 */
class HealthPremiumCalculator implements PremiumCalculatorInterface
{
    public function calculateBasePremium(array $policyData): Money
    {
        $coverageAmount = (float) ($policyData['coverage_amount'] ?? 1000000);  // ₹10 lakhs default
        
        // Base rate per ₹1000 coverage (₹4 per 1000)
        $basePerThousand = 4.0;
        $basePremium = ($coverageAmount / 1000) * $basePerThousand;

        return new Money(round($basePremium, 2));
    }

    public function applyRiskFactors(Money $premium, RiskAssessment $risk): Money
    {
        $riskScore = $risk->calculateScore();
        return $premium->multiply($riskScore);
    }

    public function applyDiscounts(Money $premium, array $discountContext): Money
    {
        $discountedPremium = $premium;

        // Claim-free discount (up to 20%)
        $claimFreeYears = (int) ($discountContext['claim_free_years'] ?? 0);
        if ($claimFreeYears > 0) {
            $discountRate = min($claimFreeYears * 0.05, 0.20);
            $discountedPremium = $discountedPremium->multiply(1 - $discountRate);
        }

        // Multi-policy discount (10%)
        if ((bool) ($discountContext['is_multi_policy'] ?? false)) {
            $discountedPremium = $discountedPremium->multiply(0.90);
        }

        // Early payment discount (3%)
        if ((bool) ($discountContext['early_payment'] ?? false)) {
            $discountedPremium = $discountedPremium->multiply(0.97);
        }

        // Loyalty discount (5-15%)
        $loyaltyYears = (int) ($discountContext['loyalty_years'] ?? 0);
        if ($loyaltyYears > 0) {
            $loyaltyDiscount = min($loyaltyYears * 0.05, 0.15);
            $discountedPremium = $discountedPremium->multiply(1 - $loyaltyDiscount);
        }

        return $discountedPremium;
    }

    public function calculateTotalPremium(array $policyData, RiskAssessment $risk, array $discounts): Money
    {
        $basePremium = $this->calculateBasePremium($policyData);
        $withRisk = $this->applyRiskFactors($basePremium, $risk);
        return $this->applyDiscounts($withRisk, $discounts);
    }

    public function addRiskFactors(RiskAssessment $risk, array $policyData): void
    {
        $age = (int) ($policyData['age'] ?? 30);

        // Age-based risk factors
        if ($age < 30) {
            $risk->addFactor('young_age', -0.10); // 10% reduction
        } elseif ($age >= 55) {
            $risk->addFactor('senior_age', 0.25); // 25% increase
        }

        // Pre-existing conditions
        $conditions = (array) ($policyData['pre_existing_conditions'] ?? []);
        if (!empty($conditions)) {
            $riskIncrease = count($conditions) * 0.10; // 10% per condition
            $risk->addFactor('pre_existing_conditions', min($riskIncrease, 0.50));
        }

        // Family size impact
        $familySize = (int) ($policyData['family_size'] ?? 1);
        if ($familySize > 3) {
            $risk->addFactor('large_family', -0.05); // 5% reduction for large families
        }

        // Health status
        $healthStatus = strtolower($policyData['health_status'] ?? 'good');
        if ($healthStatus === 'excellent') {
            $risk->addFactor('excellent_health', -0.15);
        } elseif ($healthStatus === 'poor') {
            $risk->addFactor('poor_health', 0.30);
        }
    }
}
