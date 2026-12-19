<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    #[DataProvider('gambia')]
    public function test_normalizes($in, $out, $cc = '220'): void
    {
        $this->assertSame($out, Phone::normalize($in, $cc));
    }

    public static function gambia(): array
    {
        return [['7012345', '+2207012345'], ['701 2345', '+2207012345'], ['+220 701-2345', '+2207012345'], ['002207012345', '+2207012345'], ['70123', null], ['701234567890', null], ['abc', null], ['012-345 6789', '+60123456789', '60'], ['+60 12-345 6789', '+60123456789', '60']];
    }
}
