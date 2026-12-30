# Library Management System (PHP OOP)

A simple Object-Oriented PHP Library Management System using `Book`, `Member`, `PremiumMember`, and `Library` classes with a session-backed web interface.

## Requirements

- PHP 8.0 or higher (tested on PHP 8.2.12)
- XAMPP or PHP built-in web server

## Project Structure

- `config/app.php` - Loads `.env` values and provides `loadEnv()` and `getEnvValue()`.
- `src/Book.php` - `Book` class with private properties, constants (`STATUS_AVAILABLE`, `STATUS_ISSUED`), static book counter, and getters/setters.
- `src/Member.php` - `Member` class with standard borrow limit (`DEFAULT_BORROW_LIMIT = 2`), static member counter, and getters/setters.
- `src/PremiumMember.php` - Extends `Member` and overrides `getMemberType()` and `getBorrowLimit()` (`PREMIUM_BORROW_LIMIT = 5`).
- `src/Library.php` - Manages books and members with `addBook()`, `displayAllBooks()`, `registerMember()`, `searchBook()`, `issueBook()`, `returnBook()`, `getAvailableBooks()`, and `getIssuedBooks()`.
- `assets/css/style.css` - Simple responsive layout using CSS variables.
- `index.php` - Web UI for adding books, registering members, searching, issuing, returning, and resetting demo data.

## Environment Configuration

Copy `.env.example` to `.env`:

```bash
cp .env.example .env
```

Available variables:

- `APP_NAME` - Application title shown in the header and page title.
- `APP_ENV` - Runtime environment label (for example `local`).

## Setup & Run

1. Make sure `.env` exists in the project root.
2. Run using **XAMPP** by placing the project inside `htdocs` and opening:

   `http://localhost/bloomrix/be-05-object-oriented-library-management-system/`

   Or start PHP's built-in server from the project root:

   ```bash
   php -S localhost:8000
   ```

   Then open `http://localhost:8000` in your browser.