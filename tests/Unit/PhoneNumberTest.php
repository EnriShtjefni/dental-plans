<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function numbers(): array
    {
        return [
            'albanian mobile, local' => ['069 123 4567', '+355691234567'],
            'albanian mobile, no zero' => ['69 123 4567', '+355691234567'],
            'international with +' => ['+39 333 123 4567', '+393331234567'],
            'international with 00' => ['0044 7700 900123', '+447700900123'],
            'with dashes and brackets' => ['+44 (7700) 900-123', '+447700900123'],
            'too short' => ['12345', null],
            'empty' => ['', null],
            'letters only' => ['call me', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_numbers_are_converted_to_international_format(string $input, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::e164($input, '+355'));
    }
}
