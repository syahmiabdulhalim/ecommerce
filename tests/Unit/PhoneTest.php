<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    #[DataProvider('gambia')]
    public function test_normalizes($in, $out): void
    {
        $this->assertSame($out, Phone::normalize($in, '220'));
    }

    public static function gambia(): array
    {
        return [['7012345', '+2207012345'], ['701 2345', '+2207012345'], ['+220 701-2345', '+2207012345'], ['002207012345', '+2207012345'], ['70123', null], ['701234567890', null], ['abc', null]];
    }
}
