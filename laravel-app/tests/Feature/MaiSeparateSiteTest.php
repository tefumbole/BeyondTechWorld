<?php

namespace Tests\Feature;

use App\Http\Middleware\MaiPersonalSite;
use App\Support\MaiDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaiSeparateSiteTest extends TestCase
{
    public function test_the_mai_host_uses_its_own_database_only_when_separation_is_on()
    {
        config([
            'database.mai_separate' => false,
            'database.beyond_connection' => 'sqlite',
            'database.default' => 'sqlite',
        ]);
        MaiDatabase::selectHost('mai.beyondtechworld.com');
        $this->assertSame('sqlite', DB::getDefaultConnection());

        config(['database.mai_separate' => true]);
        MaiDatabase::selectHost('mai.beyondtechworld.com');
        $this->assertSame('mai', DB::getDefaultConnection());

        MaiDatabase::selectHost('beyondtechworld.com');
        $this->assertSame('sqlite', DB::getDefaultConnection());
        config(['database.mai_separate' => false]);
    }

    public function test_the_mai_host_keeps_the_listed_services_and_hides_the_rest()
    {
        $gate = new MaiPersonalSite();
        $sales = Request::create('http://mai.beyondtechworld.com/sales', 'GET');
        $opened = $gate->handle($sales, function () {
            return response('sales', 200);
        });
        $this->assertSame(200, $opened->getStatusCode());
        $this->assertSame('sales', $opened->getContent());

        foreach (['quotations', 'products', 'letters', 'expenses', 'pos', 'admin/announcements/list', 'whatsapp-mai/inbox'] as $path) {
            $request = Request::create('http://mai.beyondtechworld.com/'.$path, 'GET');
            $response = $gate->handle($request, function () {
                return response('open', 200);
            });
            $this->assertSame(200, $response->getStatusCode(), $path);
        }

        $blocked = Request::create('http://mai.beyondtechworld.com/admin/site-content', 'GET');
        $closed = $gate->handle($blocked, function () {
            return response('no', 200);
        });
        $this->assertSame(302, $closed->getStatusCode());
        $this->assertStringContainsString('/whatsapp-mai', (string) $closed->headers->get('Location'));

        $beyond = Request::create('http://beyondtechworld.com/admin/site-content', 'GET');
        $kept = $gate->handle($beyond, function () {
            return response('beyond', 200);
        });
        $this->assertSame('beyond', $kept->getContent());
    }

    public function test_a_copied_announcement_is_not_sent_again_from_the_mai_database()
    {
        $path = storage_path('app/mai-clone-cutoff.json');
        if (is_file($path)) {
            unlink($path);
        }
        $this->assertNull(MaiDatabase::copiedMaxId('announcements'));
        file_put_contents($path, json_encode(['announcements' => 40, 'copied_at' => '2026-12-03 09:50:00']));
        $this->assertSame(40, MaiDatabase::copiedMaxId('announcements'));
        $this->assertSame('2026-12-03 09:50:00', MaiDatabase::copiedAt());
        unlink($path);
    }
}
