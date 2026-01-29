<?php

declare(strict_types=1);

namespace Insurance\ValueObjects;

/**
 * Type-safe enum for policy status with transition validation
 */
final class PolicyStatus
{
    private const DRAFT = 'DRAFT';
    private const PENDING_REVIEW = 'PENDING_REVIEW';
    private const ACTIVE = 'ACTIVE';
    private const EXPIRED = 'EXPIRED';
    private const CANCELLED = 'CANCELLED';

    private const VALID_STATUSES = [
        self::DRAFT,
        self::PENDING_REVIEW,
        self::ACTIVE,
        self::EXPIRED,
        self::CANCELLED,
    ];

    private const ALLOWED_TRANSITIONS = [
        self::DRAFT => [self::PENDING_REVIEW, self::CANCELLED],
        self::PENDING_REVIEW => [self::ACTIVE, self::DRAFT, self::CANCELLED],
        self::ACTIVE => [self::EXPIRED, self::CANCELLED],
        self::EXPIRED => [],
        self::CANCELLED => [],
    ];

    private string $status;

    public function __construct(string $status)
    {
        if (!in_array($status, self::VALID_STATUSES)) {
            throw new \InvalidArgumentException("Invalid policy status: {$status}");
        }
        $this->status = $status;
    }

    public static function draft(): self
    {
        return new self(self::DRAFT);
    }

    public static function pendingReview(): self
    {
        return new self(self::PENDING_REVIEW);
    }

    public static function active(): self
    {
        return new self(self::ACTIVE);
    }

    public static function expired(): self
    {
        return new self(self::EXPIRED);
    }

    public static function cancelled(): self
    {
        return new self(self::CANCELLED);
    }

    public function canTransitionTo(PolicyStatus $newStatus): bool
    {
        $allowedStatuses = self::ALLOWED_TRANSITIONS[$this->status] ?? [];
        return in_array($newStatus->status, $allowedStatuses);
    }

    public function transitionTo(PolicyStatus $newStatus): void
    {
        if (!$this->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Cannot transition from {$this->status} to {$newStatus->status}"
            );
        }
        $this->status = $newStatus->status;
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isPendingReview(): bool
    {
        return $this->status === self::PENDING_REVIEW;
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function isExpired(): bool
    {
        return $this->status === self::EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::CANCELLED;
    }

    public function isTerminated(): bool
    {
        return $this->isExpired() || $this->isCancelled();
    }

    public function getValue(): string
    {
        return $this->status;
    }

    public function equals(PolicyStatus $other): bool
    {
        return $this->status === $other->status;
    }

    public function __toString(): string
    {
        return $this->status;
    }
}
