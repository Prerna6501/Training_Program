<?php

declare(strict_types=1);

namespace Insurance\Policies;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\CoverageType;
use DateTimeImmutable;

/**
 * Vehicle Insurance Policy
 */
class VehiclePolicy extends AbstractPolicy
{
    private array $vehicleData = [];

    public function __construct(
        string $policyNumber,
        array $customer,
        array $vehicleData,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        Money $premium
    ) {
        parent::__construct($policyNumber, $customer, $startDate, $endDate, $premium, 'VEHICLE');
        $this->vehicleData = $vehicleData;
    }

    public function getVehicleData(): array
    {
        return $this->vehicleData;
    }

    public function calculatePremium(array $policyData): Money
    {
        // Base premium calculation
        $baseRate = 0.03; // 3% for INR
        $vehicleValue = (float) ($policyData['value'] ?? 500000);  // ₹5 lakhs default
        $basePremium = $vehicleValue * $baseRate;

        return new Money($basePremium);
    }

    public function validateCoverage(): array
    {
        $errors = [];

        if (empty($this->vehicleData['registration'])) {
            $errors[] = 'Vehicle registration is required';
        }

        if (empty($this->vehicleData['make'])) {
            $errors[] = 'Vehicle make is required';
        }

        if (empty($this->vehicleData['model'])) {
            $errors[] = 'Vehicle model is required';
        }

        if (empty($this->vehicleData['year'])) {
            $errors[] = 'Vehicle year is required';
        }

        $year = (int) ($this->vehicleData['year'] ?? 0);
        $currentYear = (int) date('Y');
        
        if ($year < $currentYear - 30 || $year > $currentYear) {
            $errors[] = 'Invalid vehicle year';
        }

        if (empty($this->vehicleData['engine_capacity'])) {
            $errors[] = 'Engine capacity is required';
        }

        if (empty($this->vehicleData['driver_age'])) {
            $errors[] = 'Driver age is required';
        }

        $driverAge = (int) $this->vehicleData['driver_age'];
        if ($driverAge < 18 || $driverAge > 85) {
            $errors[] = 'Driver age must be between 18 and 85';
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
            'vehicle' => $this->vehicleData,
            'premium' => $this->premium->format(),
            'start_date' => $this->startDate->format('Y-m-d'),
            'end_date' => $this->endDate->format('Y-m-d'),
            'risk_score' => $this->riskAssessment->calculateScore(),
        ];
    }
}
