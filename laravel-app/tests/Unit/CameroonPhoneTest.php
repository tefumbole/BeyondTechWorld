<?php

namespace Tests\Unit;

use App\Support\CameroonPhone;
use PHPUnit\Framework\TestCase;

class CameroonPhoneTest extends TestCase
{
    public function test_missing_six_after_country_code_is_restored()
    {
        $this->assertSame('237675321739', CameroonPhone::digits('+237 75321739'));
        $this->assertSame('237675321739', CameroonPhone::digits('23775321739'));
        $this->assertSame('237675321739', CameroonPhone::digits('675321739'));
        $this->assertSame('237675321739', CameroonPhone::digits('+237675321739'));
    }

    public function test_full_cameroon_number_is_unchanged()
    {
        $this->assertSame('237683430605', CameroonPhone::digits('237683430605'));
        $this->assertTrue(CameroonPhone::same('23775321739', '237675321739'));
    }
}
