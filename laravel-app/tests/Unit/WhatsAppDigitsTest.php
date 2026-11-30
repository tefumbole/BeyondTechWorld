<?php

namespace Tests\Unit;

use App\Support\CountryDialCodes;
use Tests\TestCase;

class WhatsAppDigitsTest extends TestCase
{
    public function test_any_country_keeps_its_own_code()
    {
        $this->assertSame('14155552671', CountryDialCodes::whatsappDigits('4155552671', '1'));
        $this->assertSame('447911123456', CountryDialCodes::whatsappDigits('07911123456', '44'));
        $this->assertSame('8613800138000', CountryDialCodes::whatsappDigits('13800138000', '86'));
        $this->assertSame('250788000111', CountryDialCodes::whatsappDigits('788000111', '250'));
        $this->assertSame('33612345678', CountryDialCodes::whatsappDigits('+33 6 12 34 56 78', '237'));
    }

    public function test_a_full_number_is_not_prefixed_again()
    {
        $this->assertSame('14155552671', CountryDialCodes::whatsappDigits('14155552671', '1'));
        $this->assertSame('8613800138000', CountryDialCodes::whatsappDigits('8613800138000', '86'));
    }

    public function test_an_old_cameroon_mobile_gains_the_leading_six()
    {
        $this->assertSame('237675321739', CountryDialCodes::whatsappDigits('75321739', '237'));
        $this->assertSame('237675321739', CountryDialCodes::whatsappDigits('675321739', '237'));
        $this->assertSame('237670000111', CountryDialCodes::whatsappDigits('670000111', '237'));
    }

    public function test_a_short_number_without_a_country_is_not_assumed_to_be_cameroon()
    {
        $this->assertSame('4155552671', CountryDialCodes::whatsappDigits('4155552671', ''));
    }

    public function test_a_pasted_international_number_is_not_given_another_country()
    {
        $this->assertSame('14155552671', CountryDialCodes::whatsappDigits('14155552671', '237'));
        $this->assertSame('14155552671', CountryDialCodes::whatsappDigits('+1 415 555 2671', '237'));
        $this->assertSame('250788000111', CountryDialCodes::whatsappDigits('250788000111', '1'));
        $this->assertSame('447911123456', CountryDialCodes::whatsappDigits('447911123456', '1'));
        $this->assertSame('14155552671', CountryDialCodes::whatsappDigits('4155552671', '1'));
    }

    public function test_other_countries_keep_their_own_code_when_cameroon_is_selected()
    {
        $this->assertSame('919876543210', CountryDialCodes::whatsappDigits('919876543210', '237'));
        $this->assertSame('2348012345678', CountryDialCodes::whatsappDigits('2348012345678', '1'));
        $this->assertSame('254712345678', CountryDialCodes::whatsappDigits('254712345678', '237'));
        $this->assertSame('2348012345678', CountryDialCodes::whatsappDigits('08012345678', '234'));
        $this->assertSame('250788000111', CountryDialCodes::whatsappDigits('0788000111', '250'));
    }

    public function test_the_cameroon_search_alias_does_not_change_a_current_pairing_number()
    {
        $this->assertSame('237675321739', CountryDialCodes::whatsappDigits('237675321739', '237'));
        $this->assertSame('237675321739', CountryDialCodes::whatsappDigits('237675321739', '1'));
        $this->assertSame('237675321739', CountryDialCodes::whatsappDigits('+237 6 75 32 17 39', '1'));
    }

    public function test_a_selected_country_replaces_a_leftover_cameroon_prefix()
    {
        $this->assertSame('250794006160', CountryDialCodes::whatsappDigits('+237794006160', '250'));
        $this->assertSame('254712345678', CountryDialCodes::whatsappDigits('+237712345678', '254'));
        $this->assertSame('237794006160', CountryDialCodes::whatsappDigits('+237794006160', '237'));
    }
}
