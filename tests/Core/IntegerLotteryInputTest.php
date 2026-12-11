<?php

declare(strict_types=1);

namespace Kiyosaki\Tests\Core;

use InvalidArgumentException;
use Kiyosaki\Core\Domain\DrawRecord;
use Kiyosaki\Core\Domain\StoredCombination;
use Kiyosaki\Core\Generation\CombinationGenerator;
use Kiyosaki\Core\Import\DrawImporter;
use Kiyosaki\System\Scraping\LotteryResultsParser;
use Kiyosaki\System\Scraping\ResultsClient;
use Kiyosaki\System\Storage\Database;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

final class IntegerLotteryInputTest extends TestCase
{
    public function test_draw_and_saved_combination_require_integer_lists(): void
    {
        foreach ([[1.5, 5, 10, 15, 20, 25, 30], [1, '5', 10, 15, 20, 25, 30], [1, true, 10, 15, 20, 25, 30]] as $numbers) {
            $this->assertInvalid(static fn () => new DrawRecord(1, 2026, null, $numbers));
            $this->assertInvalid(static fn () => new StoredCombination(1, 1, 2026, $numbers));
        }

        $associativeNumbers = [0 => 1, 1 => 5, 2 => 10, 3 => 15, 4 => 20, 5 => 25, 7 => 30];
        $this->assertInvalid(static fn () => new DrawRecord(1, 2026, null, $associativeNumbers));
        $this->assertInvalid(static fn () => new StoredCombination(1, 1, 2026, $associativeNumbers));
    }

    public function test_generator_rejects_non_integer_and_non_list_inputs(): void
    {
        $generator = new CombinationGenerator(new Randomizer(new Mt19937(42)));

        foreach ([
            static fn () => $generator->generate([], 1, [], [1.5]),
            static fn () => $generator->generate([], 1, ['1'], []),
            static fn () => $generator->generate([], 1, [0 => 39, 2 => 38], []),
            static fn () => $generator->generate([[1, 5, 10, 15, 20, 25, 30.5]]),
            static fn () => $generator->generate([[1, 5, 10, 15, 20, 25, 30], [2 => 2]]),
        ] as $invalidInput) {
            $this->assertInvalid($invalidInput);
        }

        foreach ($generator->generate([], 3) as $combination) {
            self::assertCount(7, $combination);
            foreach ($combination as $number) {
                self::assertIsInt($number);
            }
        }
    }

    public function test_import_rejects_invalid_api_numbers_before_inserting(): void
    {
        $path = sys_get_temp_dir().'/kiyosaki-invalid-import-'.bin2hex(random_bytes(8)).'.sqlite';
        $database = new Database($path);
        $client = new class implements ResultsClient
        {
            public function fetch(int $draw, int $year): string
            {
                return json_encode([
                    'Round' => $draw,
                    'Year' => $year,
                    'Date' => sprintf('%d-01-%02dT00:00:00', $year, $draw),
                    'LotoNumbers' => [1, 5, 10, 15, 20, 25, 30.5],
                    'LotoPrizes' => [],
                ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
            }
        };
        $importer = new DrawImporter($database, $client, new LotteryResultsParser);

        try {
            $importer->import(2026, 1, 1);
            self::fail('Importer accepted a fractional official result.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('non-integer lottery number', $exception->getMessage());
            self::assertSame([], $database->draws());
        } finally {
            unset($database);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_invalid_combination_rolls_back_the_entire_batch(): void
    {
        $path = sys_get_temp_dir().'/kiyosaki-invalid-combination-'.bin2hex(random_bytes(8)).'.sqlite';
        $database = new Database($path);
        $validNumbers = [1, 4, 8, 12, 20, 27, 39];

        try {
            try {
                $database->insertCombinations(1, 2026, [
                    $validNumbers,
                    [2, 6, 11, 17, 23, 31, 38.5],
                ]);
                self::fail('Batch accepted a fractional lottery number.');
            } catch (InvalidArgumentException $exception) {
                self::assertInstanceOf(InvalidArgumentException::class, $exception);
            }

            self::assertSame([], $database->combinations(2026));
            self::assertSame(1, $database->insertCombinations(1, 2026, [$validNumbers]));
            self::assertSame($validNumbers, $database->combinations(2026)[0]->numbers);
        } finally {
            unset($database);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function assertInvalid(callable $operation): void
    {
        try {
            $operation();
        } catch (InvalidArgumentException $exception) {
            self::assertInstanceOf(InvalidArgumentException::class, $exception);

            return;
        }

        self::fail('Malformed lottery numbers were accepted.');
    }
}
