<?php

declare(strict_types=1);

namespace Insurance\Services;

use Insurance\Policies\AbstractPolicy;
use Insurance\Policies\VehiclePolicy;
use Insurance\Policies\HealthPolicy;
use Insurance\Policies\LifePolicy;
use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\PolicyStatus;
use Insurance\Calculators\VehiclePremiumCalculator;
use Insurance\Calculators\HealthPremiumCalculator;
use Insurance\Exceptions\ValidationException;
use DateTimeImmutable;

/**
 * Service for issuing and activating policies
 */
class PolicyIssuanceService
{
    private static int $policyCounter = 0;

    /**
     * Create and activate a vehicle policy
     */
    public function createVehiclePolicy(
        array $customer,
        array $vehicleData,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate
    ): VehiclePolicy {
        $policyNumber = $this->generatePolicyNumber();
        
        $policy = new VehiclePolicy(
            $policyNumber,
            $customer,
            $vehicleData,
            $startDate,
            $endDate,
            new Money(0) // Will be calculated
        );

        // Validate coverage
        $errors = $policy->validateCoverage();
        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        // Calculate premium
        $calculator = new VehiclePremiumCalculator();
        $basePremium = $calculator->calculateBasePremium($vehicleData);
        $policy->setPremium($basePremium);

        return $policy;
    }

    /**
     * Create and activate a health policy
     */
    public function createHealthPolicy(
        array $customer,
        array $healthData,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate
    ): HealthPolicy {
        $policyNumber = $this->generatePolicyNumber();

        $policy = new HealthPolicy(
            $policyNumber,
            $customer,
            $healthData,
            $startDate,
            $endDate,
            new Money(0) // Will be calculated
        );

        // Validate coverage
        $errors = $policy->validateCoverage();
        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        // Calculate premium
        $calculator = new HealthPremiumCalculator();
        $basePremium = $calculator->calculateBasePremium($healthData);
        $policy->setPremium($basePremium);

        return $policy;
    }

    /**
     * Create a life policy
     */
    public function createLifePolicy(
        array $customer,
        array $lifeData,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate
    ): LifePolicy {
        $policyNumber = $this->generatePolicyNumber();

        $policy = new LifePolicy(
            $policyNumber,
            $customer,
            $lifeData,
            $startDate,
            $endDate,
            new Money(0) // Will be calculated
        );

        // Validate coverage
        $errors = $policy->validateCoverage();
        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        // Calculate premium
        $basePremium = $policy->calculatePremium($lifeData);
        $policy->setPremium($basePremium);

        return $policy;
    }

    /**
     * Activate a policy (move from DRAFT to PENDING_REVIEW)
     */
    public function submitForReview(AbstractPolicy $policy): void
    {
        $newStatus = PolicyStatus::pendingReview();
        $policy->changeStatus($newStatus, 'Submitted for underwriting review');
    }

    /**
     * Approve and activate a policy
     */
    public function approvePolicy(AbstractPolicy $policy): void
    {
        $newStatus = PolicyStatus::active();
        $policy->changeStatus($newStatus, 'Policy approved and activated');
    }

    /**
     * Generate unique policy number
     */
    private function generatePolicyNumber(): string
    {
        self::$policyCounter++;
        $year = date('Y');
        return sprintf('POL-%s-%05d', $year, self::$policyCounter);
    }
}
