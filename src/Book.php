<?php

declare(strict_types=1);

class Book
{
    public const STATUS_AVAILABLE = 'Available';
    public const STATUS_ISSUED = 'Issued';

    private static int $totalBooks = 0;

    private int $id;
    private string $title;
    private string $author;
    private string $isbn;
    private bool $isAvailable;
    private ?int $issuedToMemberId = null;

    public function __construct(
        int $id,
        string $title,
        string $author,
        string $isbn,
        bool $isAvailable = true
    ) {
        $this->id = $id;
        $this->setTitle($title);
        $this->setAuthor($author);
        $this->setIsbn($isbn);
        $this->isAvailable = $isAvailable;
        self::$totalBooks++;
    }

    public static function getTotalBooks(): int
    {
        return self::$totalBooks;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $title = trim($title);
        if ($title === '') {
            throw new InvalidArgumentException('Book title cannot be empty.');
        }
        $this->title = $title;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function setAuthor(string $author): void
    {
        $author = trim($author);
        if ($author === '') {
            throw new InvalidArgumentException('Author name cannot be empty.');
        }
        $this->author = $author;
    }

    public function getIsbn(): string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): void
    {
        $isbn = trim($isbn);
        if ($isbn === '') {
            throw new InvalidArgumentException('ISBN cannot be empty.');
        }
        $this->isbn = $isbn;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function setAvailable(bool $isAvailable): void
    {
        $this->isAvailable = $isAvailable;
        if ($isAvailable) {
            $this->issuedToMemberId = null;
        }
    }

    public function getIssuedToMemberId(): ?int
    {
        return $this->issuedToMemberId;
    }

    public function setIssuedToMemberId(?int $memberId): void
    {
        $this->issuedToMemberId = $memberId;
    }

    public function getStatusLabel(): string
    {
        return $this->isAvailable ? self::STATUS_AVAILABLE : self::STATUS_ISSUED;
    }
}