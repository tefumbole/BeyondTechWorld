<?php

namespace Tests\Unit;

use App\Http\Middleware\SecurityHeaders;
use App\Security\FileAlertFallback;
use App\Security\SecurityAlertDispatcher;
use App\Security\SecurityAlertPolicy;
use App\Security\SecurityAlertStore;
use App\Security\SecurityAlertText;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class SecurityAlertTest extends TestCase
{
    public function testRepeatedFailuresBecomeOneSuspectedAlert()
    {
        $state = [];
        $now = 1700000000;
        for ($i = 1; $i <= 4; $i++) {
            $decision = SecurityAlertPolicy::decide([
                'type' => 'login_failed',
                'class' => 'blocked',
            ], $state, $now + $i);
            $state = $decision['state'];
            $this->assertFalse($decision['send']);
        }
        $fifth = SecurityAlertPolicy::decide([
            'type' => 'login_failed',
            'class' => 'blocked',
            'password' => 'do-not-send',
        ], $state, $now + 5);
        $this->assertTrue($fifth['send']);
        $this->assertSame('suspected', $fifth['alert']['severity']);
        $sixth = SecurityAlertPolicy::decide([
            'type' => 'login_failed',
            'class' => 'blocked',
        ], $fifth['state'], $now + 6);
        $this->assertFalse($sixth['send']);
        $this->assertSame('suppressed', $sixth['reason']);
    }

    public function testBlockedFirewallNoiseDoesNotSend()
    {
        $state = [];
        $now = 1700000000;
        for ($i = 0; $i < 20; $i++) {
            $decision = SecurityAlertPolicy::decide([
                'type' => 'firewall',
                'class' => 'blocked',
            ], $state, $now + $i);
            $state = $decision['state'];
            $this->assertFalse($decision['send']);
            $this->assertSame('noise', $decision['reason']);
        }
        $confirmed = SecurityAlertPolicy::decide([
            'type' => 'firewall',
            'class' => 'confirmed',
        ], $state, $now + 21);
        $this->assertTrue($confirmed['send']);
        $this->assertSame('confirmed', $confirmed['alert']['severity']);
    }

    public function testAlertTextOmitsSecretsAndNamesTheIncident()
    {
        $decision = SecurityAlertPolicy::decide([
            'type' => 'mai_down',
            'class' => 'confirmed',
            'platform' => 'Whats MAI',
            'environment' => 'production',
            'otp' => '123456',
            'token' => 'secret-token',
        ], [], 1700000100);
        $text = SecurityAlertText::render($decision['alert'], 'https://beyondtechworld.com');

        $this->assertStringContainsString('Whats MAI', $text);
        $this->assertStringContainsString('Environment: production', $text);
        $this->assertStringContainsString('Severity: confirmed', $text);
        $this->assertStringContainsString('Event: Whats MAI outage', $text);
        $this->assertStringContainsString('Incident: '.$decision['alert']['incident_id'], $text);
        $this->assertStringContainsString('https://beyondtechworld.com/security/incidents/'.$decision['alert']['incident_id'], $text);
        $this->assertStringNotContainsString('123456', $text);
        $this->assertStringNotContainsString('secret-token', $text);
    }

    public function testMockWhatsAppFailureUsesTheFallbackAndRecordsLatency()
    {
        $dir = sys_get_temp_dir().'/beyond-security-'.getmypid();
        $store = new SecurityAlertStore($dir);
        $sent = [];
        $dispatcher = new SecurityAlertDispatcher(
            $store,
            function ($text) use (&$sent) {
                $sent[] = $text;

                return ['ok' => false, 'reason' => 'mock_down'];
            },
            new FileAlertFallback($dir.'/fallback.log', []),
            [
                'platform' => 'BeyondTechWorld',
                'environment' => 'staging',
                'details_url' => 'https://staging.example',
            ]
        );
        $started = microtime(true);
        $result = $dispatcher->accept([
            'type' => 'pipeline_stopped',
            'class' => 'confirmed',
        ]);
        $elapsed = (int) round((microtime(true) - $started) * 1000);

        $this->assertTrue($result['send']);
        $this->assertCount(1, $sent);
        $this->assertFalse($result['delivery']['whatsapp_ok']);
        $this->assertTrue($result['delivery']['fallback_ok']);
        $this->assertLessThan(1000, $elapsed);
        $this->assertLessThan(1000, $result['delivery']['latency_ms']);
        $saved = $store->find($result['alert']['incident_id']);
        $this->assertNotNull($saved);
        $this->assertStringNotContainsString('mock_down', SecurityAlertText::render($saved, 'https://staging.example'));
        $this->removeDir($dir);
    }

    public function testAStalePulseRaisesOnePipelineAlert()
    {
        $dir = sys_get_temp_dir().'/beyond-security-pulse-'.getmypid();
        $store = new SecurityAlertStore($dir);
        $store->write(['buckets' => [], 'heartbeat' => time() - 5000, 'deliveries' => []]);
        $calls = 0;
        $dispatcher = new SecurityAlertDispatcher(
            $store,
            function () use (&$calls) {
                $calls++;

                return ['ok' => true, 'reason' => 'mock', 'id' => 'm1'];
            },
            new FileAlertFallback($dir.'/fallback.log', []),
            ['pipeline_stale_seconds' => 900, 'details_url' => 'https://staging.example']
        );

        $first = $dispatcher->pulse();
        $second = $dispatcher->pulse();

        $this->assertTrue($first['send']);
        $this->assertSame('pipeline_stopped', $first['alert']['type']);
        $this->assertTrue($first['delivery']['whatsapp_ok']);
        $this->assertFalse($second['send']);
        $this->assertSame(1, $calls);
        $this->removeDir($dir);
    }

    public function testResponsesAdvertiseBrowserProtections()
    {
        $middleware = new SecurityHeaders();
        $response = $middleware->handle(
            \Illuminate\Http\Request::create('/'),
            function () {
                return new Response('ok');
            }
        );

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }

    protected function removeDir($dir)
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir.'/'.$item;
            if (is_file($path)) {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
