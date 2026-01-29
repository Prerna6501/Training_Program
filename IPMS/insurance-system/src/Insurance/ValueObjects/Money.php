<?php

declare(strict_types=1);

namespace Insurance\ValueObjects;

/**
 * Immutable Money value object for handling monetary amounts
 */
final class Money
{
    private float $amount;
    private string $currency;

    public function __construct(float $amount, string $currency = 'INR')
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Amount cannot be negative');
        }
        $this->amount = round($amount, 2);
        $this->currency = $currency;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function add(Money $money): Money
    {
        if ($money->currency !== $this->currency) {
            throw new \InvalidArgumentException('Cannot add money in different currencies');
        }
        return new Money($this->amount + $money->amount, $this->currency);
    }

    public function subtract(Money $money): Money
    {
        if ($money->currency !== $this->currency) {
            throw new \InvalidArgumentException('Cannot subtract money in different currencies');
        }
        $result = $this->amount - $money->amount;
        if ($result < 0) {
            $result = 0;
        }
        return new Money($result, $this->currency);
    }

    public function multiply(float $factor): Money
    {
        if ($factor < 0) {
            throw new \InvalidArgumentException('Multiplier cannot be negative');
        }
        return new Money($this->amount * $factor, $this->currency);
    }

    public function divide(float $divisor): Money
    {
        if ($divisor == 0) {
            throw new \InvalidArgumentException('Cannot divide by zero');
        }
        if ($divisor < 0) {
            throw new \InvalidArgumentException('Divisor cannot be negative');
        }
        return new Money($this->amount / $divisor, $this->currency);
    }

    public function isEqual(Money $money): bool
    {
        return $this->amount === $money->amount && $this->currency === $money->currency;
    }

    public function isGreaterThan(Money $money): bool
    {
        if ($money->currency !== $this->currency) {
            throw new \InvalidArgumentException('Cannot compare money in different currencies');
        }
        return $this->amount > $money->amount;
    }

    public function isLessThan(Money $money): bool
    {
        if ($money->currency !== $this->currency) {
            throw new \InvalidArgumentException('Cannot compare money in different currencies');
        }
        return $this->amount < $money->amount;
    }

    public function format(): string
    {
        $symbol = $this->currency === 'INR' ? '₹' : $this->currency;
        return sprintf('%s %.2f', $symbol, $this->amount);
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
