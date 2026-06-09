<?php

declare(strict_types=1);

const DB_DSN = 'pgsql:host=postgresql;dbname=test_orders_db';
const DB_USER = 'root';
const DB_PASS = 'root';

class OrderImporter
{
    private PDO $pdo;
    private int $importedCount = 0;
    private int $errorCount = 0;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function import(string $inputFile, string $errorFile): void
    {
        if (!file_exists($inputFile)) {
            throw new RuntimeException("File not found: {$inputFile}");
        }

        $handle = fopen($inputFile, 'r');
        if ($handle === false) {
            throw new RuntimeException("Cannot open file: {$inputFile}");
        }

        $errorHandle = fopen($errorFile, 'w');
        if ($errorHandle === false) {
            fclose($handle);
            throw new RuntimeException("Cannot open error file: {$errorFile}");
        }

        try {
            $this->processFile($handle, $errorHandle);
        } finally {
            fclose($handle);
            fclose($errorHandle);
        }

        echo "Imported: {$this->importedCount}, Errors: {$this->errorCount}\n";
    }

    private function processFile($handle, $errorHandle): void
    {
        $lineNumber = 0;

        while (($line = fgets($handle)) !== false) {
            $lineNumber++;
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $fields = str_getcsv($line, ';');

            if (!$this->validateFields($fields, $line, $lineNumber, $errorHandle)) {
                continue;
            }

            $itemId = (int)$fields[0];
            $customerId = (int)$fields[1];
            $comment = trim($fields[2]);

            $this->insertOrder($itemId, $customerId, $comment, $line, $lineNumber, $errorHandle);
        }
    }

    private function validateFields(array $fields, string $line, int $lineNumber, $errorHandle): bool
    {
        if (count($fields) !== 3) {
            $this->writeError($errorHandle, $line, $lineNumber, 'Invalid field count');
            return false;
        }

        if (!$this->isPositiveInt($fields[0])) {
            $this->writeError($errorHandle, $line, $lineNumber, 'Invalid item_id');
            return false;
        }

        if (!$this->isPositiveInt($fields[1])) {
            $this->writeError($errorHandle, $line, $lineNumber, 'Invalid customer_id');
            return false;
        }

        if (trim($fields[2]) === '') {
            $this->writeError($errorHandle, $line, $lineNumber, 'Empty comment');
            return false;
        }

        return true;
    }

    private function isPositiveInt(string $value): bool
    {
        if (!ctype_digit(trim($value))) {
            return false;
        }

        return (int)$value > 0;
    }

    private function insertOrder(int $itemId, int $customerId, string $comment, string $line, int $lineNumber, $errorHandle): void
    {
        if (!$this->entityExists('merchandise', $itemId)) {
            $this->writeError($errorHandle, $line, $lineNumber, "Item {$itemId} not found");
            return;
        }

        if (!$this->entityExists('clients', $customerId)) {
            $this->writeError($errorHandle, $line, $lineNumber, "Client {$customerId} not found");
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (item_id, customer_id, comment, status, order_date) VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([$itemId, $customerId, $comment, 'new', date('Y-m-d H:i:s')]);
        $this->importedCount++;
    }

    private function entityExists(string $table, int $id): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function writeError($handle, string $line, int $lineNumber, string $reason): void
    {
        fwrite($handle, "Line {$lineNumber}: {$reason} | {$line}\n");
        $this->errorCount++;
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getErrorCount(): int
    {
        return $this->errorCount;
    }
}

try {
    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $inputFile = $argv[1] ?? 'test_data.csv';
    $errorFile = $argv[2] ?? 'errors.log';

    $importer = new OrderImporter($pdo);
    $importer->import($inputFile, $errorFile);
} catch (Throwable $e) {
    fwrite(STDERR, "Error: {$e->getMessage()}\n");
    exit(1);
}
