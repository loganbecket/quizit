# Quizit

Quizit is a study app for flashcard sets. You make a set of terms and definitions, then study them with flashcards and practice tests.

## Features

- Create a set by typing cards or by pasting a list from Word, Excel, Google Docs, or a text file.
- Flip through flashcards in order or shuffled. You can show the term or the definition first.
- Take multiple-choice practice tests as many times as you want.
- Retest only the cards that you missed.
- See your recent test scores for each set.

## Requirements

- PHP 8.3 or later
- Composer
- Node.js and npm

## Setup

Clone the repository and run the setup script from the project folder:

```bash
composer run setup
```

The script installs the dependencies and creates the `.env` file. It also creates the SQLite database and builds the frontend.

## Run the app

```bash
composer run dev
```

Open http://localhost:8000 and create an account.

## Sample set

The project includes a sample set of 57 Latin cards about Roman life and mythology. This command adds the set to the newest account:

```bash
php artisan db:seed --class=LatinSetSeeder
```

## Tests

```bash
composer test
```

## License

Quizit uses the MIT License. See [LICENSE](LICENSE).
