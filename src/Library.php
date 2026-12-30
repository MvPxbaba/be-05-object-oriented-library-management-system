<?php

declare(strict_types=1);

class Library
{
    private array $books = [];

    private array $members = [];

    private string $name;
    private bool $isOpen = true;

    public function __construct(string $name = 'City Library')
    {
        $this->name = trim($name) !== '' ? trim($name) : 'City Library';
    }

    public function __destruct()
    {
        // Mark instance closed at request end without clearing persisted books/members
        $this->isOpen = false;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function addBook(Book $book): string
    {
        if (isset($this->books[$book->getId()])) {
            throw new RuntimeException('Book ID already exists.');
        }

        $this->books[$book->getId()] = $book;
        return 'Book "' . $book->getTitle() . '" added.';
    }

    public function displayAllBooks(): array
    {
        return array_values($this->books);
    }

    public function registerMember(Member $member): string
    {
        if (isset($this->members[$member->getId()])) {
            throw new RuntimeException('Member ID already exists.');
        }

        $newNumber = strtolower($member->getMembershipNumber());
        foreach ($this->members as $existing) {
            if (strtolower($existing->getMembershipNumber()) === $newNumber) {
                throw new RuntimeException('Membership number is already registered.');
            }
        }

        $this->members[$member->getId()] = $member;
        return $member->getMemberType() . ' member "' . $member->getName() . '" registered.';
    }

    public function getAllMembers(): array
    {
        return array_values($this->members);
    }

    public function findMemberById(int $memberId): ?Member
    {
        return $this->members[$memberId] ?? null;
    }

    public function findBookById(int $bookId): ?Book
    {
        return $this->books[$bookId] ?? null;
    }

    public function searchBook(string $query): array
    {
        $needle = strtolower(trim($query));
        if ($needle === '') {
            return $this->displayAllBooks();
        }

        $matches = [];
        foreach ($this->books as $book) {
            $haystack = strtolower(
                $book->getTitle() . ' ' . $book->getAuthor() . ' ' . $book->getIsbn()
            );
            if (str_contains($haystack, $needle)) {
                $matches[] = $book;
            }
        }

        return $matches;
    }

    public function issueBook(int $bookId, int $memberId): string
    {
        $book = $this->findBookById($bookId);
        if ($book === null) {
            throw new RuntimeException('Book not found.');
        }

        $member = $this->findMemberById($memberId);
        if ($member === null) {
            throw new RuntimeException('Member not found.');
        }

        if (!$book->isAvailable()) {
            throw new RuntimeException('Book is already issued.');
        }

        if (!$member->canBorrow()) {
            throw new RuntimeException(
                $member->getName() . ' reached the borrow limit (' . $member->getBorrowLimit() . ').'
            );
        }

        $book->setAvailable(false);
        $book->setIssuedToMemberId($member->getId());
        $member->addBorrowedBook($book->getId());

        return '"' . $book->getTitle() . '" issued to ' . $member->getName() . '.';
    }

    public function returnBook(int $bookId): string
    {
        $book = $this->findBookById($bookId);
        if ($book === null) {
            throw new RuntimeException('Book not found.');
        }

        if ($book->isAvailable()) {
            throw new RuntimeException('Book is already marked as available.');
        }

        $memberId = $book->getIssuedToMemberId();
        if ($memberId !== null) {
            $member = $this->findMemberById($memberId);
            $member?->removeBorrowedBook($bookId);
        }

        $book->setAvailable(true);
        return '"' . $book->getTitle() . '" returned.';
    }

    public function getAvailableBooks(): array
    {
        return array_values(
            array_filter(
                $this->books,
                static fn(Book $book): bool => $book->isAvailable()
            )
        );
    }

    public function getIssuedBooks(): array
    {
        return array_values(
            array_filter(
                $this->books,
                static fn(Book $book): bool => !$book->isAvailable()
            )
        );
    }

    public function getNextBookId(): int
    {
        return empty($this->books) ? 1 : max(array_keys($this->books)) + 1;
    }

    public function getNextMemberId(): int
    {
        return empty($this->members) ? 1 : max(array_keys($this->members)) + 1;
    }
}