<?php

namespace Tests\Unit;

use App\Support\RolePermissionMenu;
use PHPUnit\Framework\TestCase;

class RolePermissionMenuTest extends TestCase
{
    public function testArrangeFollowsTheSideMenuOrder()
    {
        $sections = RolePermissionMenu::arrange(['report', 'contracts', 'dashboard']);

        $this->assertSame('report', $sections[0]['key']);
        $this->assertSame('contracts', $sections[1]['key']);
        $this->assertSame('dashboard', $sections[2]['key']);
    }

    public function testAWholeMenuStillShowsEveryChildUntilOneItemIsTicked()
    {
        $siblings = ['contracts_module', 'contracts-list', 'contracts-dashboard'];

        $this->assertTrue(RolePermissionMenu::visible(['contracts_module'], 'contracts-list', 'contracts_module', $siblings));
        $this->assertTrue(RolePermissionMenu::visible(['contracts_module'], 'contracts-dashboard', 'contracts_module', $siblings));
        $this->assertFalse(RolePermissionMenu::visible(['contracts_module', 'contracts-list'], 'contracts-dashboard', 'contracts_module', $siblings));
        $this->assertTrue(RolePermissionMenu::visible(['contracts_module', 'contracts-list'], 'contracts-list', 'contracts_module', $siblings));
    }

    public function testPermissionNamesAreUnique()
    {
        $seen = [];
        foreach (RolePermissionMenu::arrange([]) as $section) {
            foreach ($section['items'] as $item) {
                $this->assertArrayNotHasKey($item['name'], $seen, $item['name'].' is listed twice');
                $seen[$item['name']] = $section['key'];
            }
        }
        $this->assertGreaterThan(100, count($seen));
    }
}
