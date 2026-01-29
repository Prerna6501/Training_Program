<?php

declare(strict_types=1);

namespace Insurance\Calculators;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\RiskAssessment;

/**
 * Interface for premium calculation strategies
 */
interface PremiumCalculatorInterface
{
    public function calculateBasePremium(array $policyData): Money;
    public function applyRiskFactors(Money $premium, RiskAssessment $risk): Money;
    public function applyDiscounts(Money $premium, array $discountContext): Money;
    public function calculateTotalPremium(array $policyData, RiskAssessment $risk, array $discounts): Money;
}
