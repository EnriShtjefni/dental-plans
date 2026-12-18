<?php

namespace Tests\Unit;

use App\Models\Clinic;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SenderNameTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function names(): array
    {
        return [
            'words joined while they fit' => ['Demo Dental Clinic Tirana', 'DemoDental'],
            'whole words only' => ['Klinika Dentare Shëndeti', 'Klinika'],
            'albanian letters become plain' => ['Ëndërr Dent', 'EnderrDent'],
            'one long word is cut' => ['Dentalcarealbania', 'Dentalcarea'],
            'short name' => ['Smile', 'Smile'],
            'digits only falls back' => ['123', 'Clinic'],
        ];
    }

    #[DataProvider('names')]
    public function test_a_valid_sender_name_is_suggested_from_the_clinic_name(string $clinic, string $expected): void
    {
        $suggested = Clinic::suggestSenderName($clinic);

        $this->assertSame($expected, $suggested);
        $this->assertMatchesRegularExpression(Clinic::SENDER_NAME_PATTERN, $suggested);
    }
}
