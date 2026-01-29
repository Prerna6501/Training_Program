<?php

declare(strict_types=1);

namespace Insurance\Calculators;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\RiskAssessment;

/**
 * Premium calculator for Vehicle Insurance
 */
class VehiclePremiumCalculator implements PremiumCalculatorInterface
{
    public function calculateBasePremium(array $policyData): Money
    {
        $vehicleValue = (float) ($policyData['value'] ?? 500000);  // ₹5 lakhs (typical car value)
        $baseRate = 0.03; // 3% for INR
        
        // Adjust rate by vehicle type
        $type = strtolower($policyData['type'] ?? 'car');
        $typeMultiplier = match ($type) {
            'motorcycle' => 1.5,
            'truck' => 1.3,
            'van' => 1.2,
            default => 1.0, // car
        };

        $basePremium = $vehicleValue * $baseRate * $typeMultiplier;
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
            $discountRate = min($claimFreeYears * 0.05, 0.20); // 5% per year, max 20%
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

        // Loyalty discount (5-15% based on customer age)
        $loyaltyYears = (int) ($discountContext['loyalty_years'] ?? 0);
        if ($loyaltyYears > 0) {
            $loyaltyDiscount = min($loyaltyYears * 0.05, 0.15); // 5% per year, max 15%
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
        $year = (int) ($policyData['year'] ?? date('Y'));
        $age = $year - date('Y');
        
        // Vehicle age factor
        if ($age > 10) {
            $risk->addFactor('old_vehicle', 0.15); // 15% increase
        } elseif ($age < 3) {
            $risk->addFactor('new_vehicle', -0.05); // 5% decrease
        }

        // Engine capacity factor
        $engineCapacity = (int) ($policyData['engine_capacity'] ?? 2000);
        if ($engineCapacity > 2000) {
            $risk->addFactor('large_engine', 0.15);
        }

        // Driver age factor
        $driverAge = (int) ($policyData['driver_age'] ?? 35);
        if ($driverAge < 25) {
            $risk->addFactor('young_driver', 0.20);
        } elseif ($driverAge > 65) {
            $risk->addFactor('senior_driver', 0.15);
        }

        // Location risk (would come from external data)
        $location = $policyData['location'] ?? 'urban';
        if (strtolower($location) === 'rural') {
            $risk->addFactor('rural_location', -0.10);
        }
    }
}
