<?php

namespace Tests\Unit;

use App\Support\GsmText;
use PHPUnit\Framework\TestCase;

class GsmTextTest extends TestCase
{
    public function test_albanian_letters_become_plain_and_gsm_letters_stay(): void
    {
        $this->assertSame('Pershendetje, ju kujtojme takimin. Çe mire!', GsmText::toGsm7('Përshëndetje, ju kujtojmë takimin. Çë mirë!'));
        $this->assertSame('Città, perché, Grüße, señor', GsmText::toGsm7('Città, perché, Grüße, señor'));
        $this->assertSame("rendez-vous a l'hotel - 13:00", GsmText::toGsm7('rendez-vous â l’hôtel – 13:00'));
    }
}
