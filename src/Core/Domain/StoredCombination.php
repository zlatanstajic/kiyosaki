<?php

declare(strict_types=1);

namespace Kiyosaki\Core\Domain;

use InvalidArgumentException;

final readonly class StoredCombination
{
    /** @param list<int> $numbers */
    public function __construct(
        public int $id,
        public int $draw,
        public int $year,
        public array $numbers,
    ) {
        if ($this->id < 0 || $this->draw < 1 || $this->year < 1900 || $this->year > 9999) {
            throw new InvalidArgumentException('Combination identity is invalid.');
        }

        self::assertNumbers($this->numbers);
    }

    private static function assertNumbers(mixed $numbers): void
    {
        if (! is_array($numbers) || ! array_is_list($numbers) || count($numbers) !== 7) {
            throw new InvalidArgumentException('A combination must contain seven unique numbers.');
        }

        foreach ($numbers as $number) {
            if (! is_int($number)) {
                throw new InvalidArgumentException('Combination numbers must be integers.');
            }
        }

        if (count(array_unique($numbers)) !== 7) {
            throw new InvalidArgumentException('A combination must contain seven unique numbers.');
        }

        foreach ($numbers as $number) {
            if ($number < 1 || $number > 39) {
                throw new InvalidArgumentException('Combination numbers must be between 1 and 39.');
            }
        }
    }
}
