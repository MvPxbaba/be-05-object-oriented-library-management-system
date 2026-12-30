<?php

declare(strict_types=1);

class PremiumMember extends Member
{
    public const PREMIUM_BORROW_LIMIT = 5;

    private int $discountPercent;

    public function __construct(
        int $id,
        string $name,
        string $email,
        string $membershipNumber,
        int $discountPercent = 20
    ) {
        parent::__construct($id, $name, $email, $membershipNumber);
        $this->setDiscountPercent($discountPercent);
    }

    public function getDiscountPercent(): int
    {
        return $this->discountPercent;
    }

    public function setDiscountPercent(int $discountPercent): void
    {
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException('Discount must be between 0 and 100.');
        }
        $this->discountPercent = $discountPercent;
    }

    // Override standard member type and borrow limit for premium accounts
    public function getMemberType(): string
    {
        return 'Premium';
    }

    public function getBorrowLimit(): int
    {
        return self::PREMIUM_BORROW_LIMIT;
    }
}