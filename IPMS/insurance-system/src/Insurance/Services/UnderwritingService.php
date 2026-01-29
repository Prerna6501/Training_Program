<?php

declare(strict_types=1);

namespace Insurance\Services;

use Insurance\Policies\AbstractPolicy;
use Insurance\Calculators\VehiclePremiumCalculator;
use Insurance\Calculators\HealthPremiumCalculator;
use Insurance\ValueObjects\RiskAssessment;
use Insurance\ValueObjects\Money;

/**
 * Service for underwriting and risk assessment
 */
class UnderwritingService
{
    /**
     * Assess and apply risk factors to a policy
     */
    public function assessRisk(AbstractPolicy $policy, array $policyData): RiskAssessment
    {
        $risk = new RiskAssessment();

        $policyType = $policy->getPolicyType();

        if ($policyType === 'VEHICLE') {
            $calculator = new VehiclePremiumCalculator();
            $calculator->addRiskFactors($risk, $policyData);
        } elseif ($policyType === 'HEALTH') {
            $calculator = new HealthPremiumCalculator();
            $calculator->addRiskFactors($risk, $policyData);
        }

        return $risk;
    }

    /**
     * Calculate final premium with all adjustments
     */
    public function calculateFinalPremium(
        AbstractPolicy $policy,
        array $discounts = []
    ): Money {
        $basePremium = $policy->getPremium();
        $risk = $policy->getRiskAssessment();

        $policyType = $policy->getPolicyType();

        if ($policyType === 'VEHICLE') {
            $calculator = new VehiclePremiumCalculator();
            return $calculator->applyDiscounts(
                $calculator->applyRiskFactors($basePremium, $risk),
                $discounts
            );
        } elseif ($policyType === 'HEALTH') {
            $calculator = new HealthPremiumCalculator();
            return $calculator->applyDiscounts(
                $calculator->applyRiskFactors($basePremium, $risk),
                $discounts
            );
        }

        return $basePremium;
    }

    /**
     * Generate premium breakdown report
     */
    public function getPremiumBreakdown(
        AbstractPolicy $policy,
        array $policyData,
        array $discounts = []
    ): array {
        $basePremium = $policy->getPremium();
        $risk = $policy->getRiskAssessment();

        $policyType = $policy->getPolicyType();
        $calculator = match ($policyType) {
            'VEHICLE' => new VehiclePremiumCalculator(),
            'HEALTH' => new HealthPremiumCalculator(),
            default => null,
        };

        if (!$calculator) {
            return ['error' => 'Unknown policy type'];
        }

        $withRisk = $calculator->applyRiskFactors($basePremium, $risk);
        $riskAdjustment = $withRisk->subtract($basePremium);

        $finalPremium = $calculator->applyDiscounts($withRisk, $discounts);
        $discount = $withRisk->subtract($finalPremium);

        return [
            'base_premium' => $basePremium->format(),
            'risk_adjustment' => $riskAdjustment->format(),
            'risk_score' => number_format($risk->calculateScore(), 2),
            'discount' => $discount->format(),
            'final_premium' => $finalPremium->format(),
            'risk_factors' => $risk->getAllFactors(),
        ];
    }
}
