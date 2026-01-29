<?php

declare(strict_types=1);

namespace Insurance\Policies;

use Insurance\ValueObjects\Money;
use Insurance\ValueObjects\PolicyStatus;
use Insurance\ValueObjects\CoverageType;
use Insurance\ValueObjects\RiskAssessment;
use Insurance\Exceptions\InvalidPolicyStateException;
use Insurance\Exceptions\ValidationException;
use DateTimeImmutable;

/**
 * Abstract base class for all insurance policies
 */
abstract class AbstractPolicy
{
    protected string $policyNumber;
    protected PolicyStatus $status;
    protected Money $premium;
    protected array $customer;
    protected DateTimeImmutable $startDate;
    protected DateTimeImmutable $endDate;
    protected array $endorsements = [];
    protected array $statusHistory = [];
    protected array $coverages = [];
    protected RiskAssessment $riskAssessment;
    protected string $policyType;

    public function __construct(
        string $policyNumber,
        array $customer,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        Money $premium,
        string $policyType
    ) {
        $this->policyNumber = $policyNumber;
        $this->customer = $customer;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->premium = $premium;
        $this->policyType = $policyType;
        $this->status = PolicyStatus::draft();
        $this->riskAssessment = new RiskAssessment();
        
        $this->recordStatusHistory('DRAFT', 'Policy created');
    }

    public function getPolicyNumber(): string
    {
        return $this->policyNumber;
    }

    public function getStatus(): PolicyStatus
    {
        return $this->status;
    }

    public function getPremium(): Money
    {
        return $this->premium;
    }

    public function getCustomer(): array
    {
        return $this->customer;
    }

    public function getStartDate(): DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): DateTimeImmutable
    {
        return $this->endDate;
    }

    public function getPolicyType(): string
    {
        return $this->policyType;
    }

    public function getRiskAssessment(): RiskAssessment
    {
        return $this->riskAssessment;
    }

    public function setPremium(Money $premium): void
    {
        $this->premium = $premium;
    }

    public function setRiskAssessment(RiskAssessment $riskAssessment): void
    {
        $this->riskAssessment = $riskAssessment;
    }

    public function addCoverage(CoverageType $coverage): void
    {
        $this->coverages[$coverage->getName()] = $coverage;
    }

    public function getCoverages(): array
    {
        return $this->coverages;
    }

    public function getCoverage(string $name): ?CoverageType
    {
        return $this->coverages[$name] ?? null;
    }

    /**
     * Change policy status with validation
     */
    public function changeStatus(PolicyStatus $newStatus, string $reason = ''): void
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            throw new InvalidPolicyStateException(
                "Cannot transition from {$this->status} to {$newStatus}"
            );
        }

        $this->status = $newStatus;
        $this->recordStatusHistory($newStatus->getValue(), $reason);
    }

    /**
     * Add endorsement and recalculate premium
     */
    public function addEndorsement(array $endorsement): void
    {
        $endorsement['date'] = new DateTimeImmutable();
        $this->endorsements[] = $endorsement;
    }

    public function getEndorsements(): array
    {
        return $this->endorsements;
    }

    /**
     * Calculate pro-rata refund for cancellation
     */
    public function calculateRefund(DateTimeImmutable $cancellationDate): Money
    {
        if ($cancellationDate < $this->startDate || $cancellationDate > $this->endDate) {
            throw new \InvalidArgumentException('Cancellation date must be within policy period');
        }

        $totalDays = $this->endDate->diff($this->startDate)->days;
        if ($totalDays === 0) {
            return new Money(0);
        }

        $unusedDays = $this->endDate->diff($cancellationDate)->days;
        
        $refundPercentage = $unusedDays / $totalDays;
        $refundAmount = $this->premium->multiply($refundPercentage);

        // Deduct cancellation fee (5% of premium)
        $cancellationFee = $this->premium->multiply(0.05);
        return $refundAmount->subtract($cancellationFee);
    }

    /**
     * Cancel the policy
     */
    public function cancel(DateTimeImmutable $cancellationDate, string $reason = ''): Money
    {
        $newStatus = PolicyStatus::cancelled();
        if (!$this->status->canTransitionTo($newStatus)) {
            throw new InvalidPolicyStateException('Cannot cancel policy in current state');
        }

        $refund = $this->calculateRefund($cancellationDate);
        $this->changeStatus($newStatus, "Cancelled: {$reason}");

        return $refund;
    }

    /**
     * Record status change in history
     */
    protected function recordStatusHistory(string $status, string $reason = ''): void
    {
        $this->statusHistory[] = [
            'status' => $status,
            'reason' => $reason,
            'timestamp' => new DateTimeImmutable(),
        ];
    }

    public function getStatusHistory(): array
    {
        return $this->statusHistory;
    }

    abstract public function calculatePremium(array $policyData): Money;

    abstract public function validateCoverage(): array;

    abstract public function getDetails(): array;
}
