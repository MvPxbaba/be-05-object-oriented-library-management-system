<?php

declare(strict_types=1);

class Member
{
    public const DEFAULT_BORROW_LIMIT = 2;

    protected static int $totalMembers = 0;

    private int $id;
    private string $name;
    private string $email;
    private string $membershipNumber;

    protected array $borrowedBookIds = [];

    public function __construct(
        int $id,
        string $name,
        string $email,
        string $membershipNumber
    ) {
        $this->id = $id;
        $this->setName($name);
        $this->setEmail($email);
        $this->setMembershipNumber($membershipNumber);
        self::$totalMembers++;
    }

    public static function getTotalMembers(): int
    {
        return self::$totalMembers;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Member name cannot be empty.');
        }
        $this->name = $name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        $this->email = $email;
    }

    public function getMembershipNumber(): string
    {
        return $this->membershipNumber;
    }

    public function setMembershipNumber(string $membershipNumber): void
    {
        $membershipNumber = trim($membershipNumber);
        if ($membershipNumber === '') {
            throw new InvalidArgumentException('Membership number cannot be empty.');
        }
        $this->membershipNumber = $membershipNumber;
    }

    public function getMemberType(): string
    {
        return 'Standard';
    }

    public function getBorrowLimit(): int
    {
        return self::DEFAULT_BORROW_LIMIT;
    }

    public function getBorrowedBookIds(): array
    {
        return $this->borrowedBookIds;
    }

    public function canBorrow(): bool
    {
        return count($this->borrowedBookIds) < $this->getBorrowLimit();
    }

    public function addBorrowedBook(int $bookId): void
    {
        if (!in_array($bookId, $this->borrowedBookIds, true)) {
            $this->borrowedBookIds[] = $bookId;
        }
    }

    public function removeBorrowedBook(int $bookId): void
    {
        $this->borrowedBookIds = array_values(
            array_filter(
                $this->borrowedBookIds,
                static fn(int $id): bool => $id !== $bookId
            )
        );
    }
}