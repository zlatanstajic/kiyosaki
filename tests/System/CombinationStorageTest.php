<?php

declare(strict_types=1);

namespace Kiyosaki\Tests\System;

use InvalidArgumentException;
use Kiyosaki\System\Storage\Database;
use PHPUnit\Framework\TestCase;

final class CombinationStorageTest extends TestCase
{
    public function test_permutations_of_a_combination_are_stored_once_per_target(): void
    {
        $database = new Database(':memory:');
        $numbers = [1, 4, 8, 12, 20, 27, 39];

        self::assertSame(1, $database->insertCombinations(2, 2026, [$numbers]));
        self::assertSame(0, $database->insertCombinations(2, 2026, [array_reverse($numbers)]));
        self::assertSame(1, $database->insertCombinations(3, 2026, [array_reverse($numbers)]));
        self::assertSame(1, $database->insertCombinations(2, 2027, [array_reverse($numbers)]));
        self::assertCount(2, $database->combinations(2026));
        self::assertCount(1, $database->combinations(2027));
    }

    public function test_legacy_unsorted_records_are_recognized_without_rewriting_them(): void
    {
        $database = new Database(':memory:');
        $numbers = [39, 27, 20, 12, 8, 4, 1];
        $connection = $database->connection();
        $connection->prepare(
            'INSERT INTO combinations (draw, year, numbers) VALUES (2, 2026, :numbers)'
        )->execute(['numbers' => json_encode($numbers, JSON_THROW_ON_ERROR)]);

        self::assertSame(0, $database->insertCombinations(2, 2026, [array_reverse($numbers)]));
        self::assertSame(
            json_encode($numbers, JSON_THROW_ON_ERROR),
            $connection->query('SELECT numbers FROM combinations WHERE draw = 2 AND year = 2026')->fetchColumn(),
        );
        self::assertCount(1, $database->combinations(2026));
    }

    public function test_invalid_combination_rolls_back_the_entire_batch(): void
    {
        $database = new Database(':memory:');
        $valid = [1, 4, 8, 12, 20, 27, 39];
        $invalid = [1, 4, 8, 12, 20, 27, 40];

        try {
            $database->insertCombinations(2, 2026, [$valid, $invalid]);
            self::fail('Expected invalid lottery numbers to be rejected.');
        } catch (InvalidArgumentException) {
            self::assertSame([], $database->combinations(2026));
        }
    }

    public function test_a_mixed_duplicate_batch_only_inserts_new_number_sets(): void
    {
        $database = new Database(':memory:');
        $first = [1, 4, 8, 12, 20, 27, 39];
        $second = [2, 6, 11, 17, 23, 31, 38];

        self::assertSame(2, $database->insertCombinations(2, 2026, [$first, array_reverse($first), $second]));
        self::assertCount(2, $database->combinations(2026));
    }
}
