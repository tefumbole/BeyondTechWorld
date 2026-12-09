<?php

namespace Tests\Unit;

use App\Support\BlockedParty;
use PHPUnit\Framework\TestCase;

class BlockedPartyTest extends TestCase
{
    public function testTheUnauthorizedAccountCannotMoveMoney()
    {
        $this->assertTrue(BlockedParty::refusesMoney('NGABO GAMENI FRANCK JUNIOR'));
        $this->assertTrue(BlockedParty::refusesMoney('ngabo   gameni'));
        $this->assertTrue(BlockedParty::refusesMoney('237680391108'));
        $this->assertTrue(BlockedParty::refusesMoney('+237 680 39 11 08'));
        $this->assertTrue(BlockedParty::refusesMoney(['Client', '237680391108']));
        $this->assertFalse(BlockedParty::refusesMoney('FRANCK JUNIOR'));
        $this->assertFalse(BlockedParty::refusesMoney('237677000000'));
    }

    public function testABlockedNameIsRefusedWhereverNamesAreChecked()
    {
        $this->assertTrue(BlockedParty::matches('NGABO GAMENI FRANCK JUNIOR'));
        $this->assertTrue(BlockedParty::matches('ARTX probe'));
        $this->assertFalse(BlockedParty::matches('Beyond Tech World'));
    }
}
