#!/usr/bin/env python3
"""Add the Whats MAI send client to a Laravel app. PHP 7.4 safe."""
import pathlib
import re
import sys

CLASS = r'''<?php

namespace App\Services\Mai;

class MaiApiSend
{
    public static function enabled()
    {
        $provider = strtolower(trim((string) self::config('provider', 'wasender')));

        return $provider === 'mai' && self::tokens() !== [];
    }

    public static function tokens()
    {
        $tokens = [];
        foreach (['mai_access_token', 'mai_access_token_fallback'] as $key) {
            $token = trim((string) self::config($key, ''));
            if (preg_match('/^[a-f0-9]{64}$/', $token) && ! in_array($token, $tokens, true)) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    public static function send(array $fields)
    {
        $tokens = self::tokens();
        if ($tokens === []) {
            return ['success' => false, 'error' => 'Whats MAI is not linked for sending.', 'http' => 0];
        }
        $last = ['success' => false, 'error' => 'Whats MAI is not linked for sending.', 'http' => 0];
        foreach ($tokens as $index => $token) {
            $last = self::post($token, $fields);
            $another = $index < count($tokens) - 1;
            if (! empty($last['success']) || ! $another || ! empty($last['uncertain'])) {
                return $last;
            }
        }

        return $last;
    }

    public static function publish($path, $name)
    {
        $path = (string) $path;
        if (preg_match('#^https://#i', $path)) {
            return $path;
        }
        if (! is_file($path)) {
            return '';
        }
        $dir = base_path('public/uploads/mai-outbox');
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return '';
        }
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext);
        $file = bin2hex(random_bytes(16)).($ext !== '' ? '.'.$ext : '');
        if (! @copy($path, $dir.'/'.$file)) {
            return '';
        }
        @chmod($dir.'/'.$file, 0644);

        return rtrim(asset('public/uploads/mai-outbox/'.$file), '/');
    }

    protected static function config($key, $default = '')
    {
        foreach (['services.whatsapp.', 'services.wasender.', 'services.mai.'] as $prefix) {
            $value = config($prefix.$key);
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return $default;
    }

    protected static function post($token, array $fields)
    {
        $url = trim((string) self::config('mai_api_url', 'https://whatsmai.com/api/send-message'));
        if ($url === '') {
            $url = 'https://whatsmai.com/api/send-message';
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.$token,
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($fields),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err) {
            return ['success' => false, 'error' => $err, 'http' => $http];
        }
        $decoded = json_decode($body, true);
        $apiSuccess = is_array($decoded) && isset($decoded['success']) ? $decoded['success'] : null;
        $apiMessage = is_array($decoded)
            ? (string) (isset($decoded['message']) ? $decoded['message'] : (isset($decoded['error']) ? $decoded['error'] : ''))
            : '';
        if ($http >= 400 || $apiSuccess === false) {
            return [
                'success' => false,
                'uncertain' => $http === 202,
                'error' => $apiMessage !== '' ? $apiMessage : ('HTTP '.$http),
                'http' => $http,
            ];
        }

        return [
            'success' => true,
            'http' => $http,
            'msg_id' => is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : null,
        ];
    }
}
'''

HOOK = r'''<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MaiHookController extends Controller
{
    public function receive(Request $request)
    {
        $body = (string) $request->getContent();
        $signed = (string) $request->header('X-Mai-Signature', '');
        if ($signed === '') {
            $signed = (string) $request->header('X-Webhook-Signature', '');
        }
        $headerSecret = (string) $request->header('X-Webhook-Secret', '');
        $ok = false;
        foreach (['mai_webhook_secret', 'mai_webhook_secret_fallback'] as $key) {
            $secret = trim((string) config('services.whatsapp.'.$key, config('services.wasender.'.$key, '')));
            if ($secret === '') {
                continue;
            }
            $expected = 'sha256='.hash_hmac('sha256', $body, $secret);
            if (hash_equals($expected, $signed) || ($headerSecret !== '' && hash_equals($secret, $headerSecret))) {
                $ok = true;
                break;
            }
        }
        if (! $ok) {
            return response()->json(['ok' => false], 401);
        }

        return response()->json(['ok' => true]);
    }
}
'''

TEXT_HOOK = '''
        if (\\App\\Services\\Mai\\MaiApiSend::enabled()) {
            $to = $this->formatPhone($phone);
            if (! $to) {
                return ['success' => false, 'error' => 'Invalid WhatsApp number'];
            }

            return \\App\\Services\\Mai\\MaiApiSend::send(['to' => $to, 'text' => (string) $message]);
        }
'''

DOC_HOOK = '''
        if (\\App\\Services\\Mai\\MaiApiSend::enabled()) {
            if (! is_file($localPath)) {
                return ['success' => false, 'error' => 'Document file not found.'];
            }
            $to = $this->formatPhone($phone);
            if (! $to) {
                return ['success' => false, 'error' => 'Invalid WhatsApp number'];
            }
            $name = $fileName ?: basename($localPath);
            $url = \\App\\Services\\Mai\\MaiApiSend::publish($localPath, $name);
            if ($url === '') {
                return ['success' => false, 'error' => 'The file could not be read.'];
            }

            return \\App\\Services\\Mai\\MaiApiSend::send([
                'to' => $to,
                'text' => $caption !== null && $caption !== '' ? (string) $caption : (string) $name,
                'documentUrl' => $url,
                'fileName' => (string) $name,
            ]);
        }
'''

CONFIG_KEYS = """        'provider' => env('WHATSAPP_PROVIDER', 'wasender'),
        'mai_access_token' => env('MAI_ACCESS_TOKEN', ''),
        'mai_access_token_fallback' => env('MAI_ACCESS_TOKEN_FALLBACK', ''),
        'mai_webhook_secret' => env('MAI_WEBHOOK_SECRET', ''),
        'mai_webhook_secret_fallback' => env('MAI_WEBHOOK_SECRET_FALLBACK', ''),
        'mai_api_url' => env('MAI_API_URL', 'https://whatsmai.com/api/send-message'),
"""

ENV_BLOCK = """
# Whats MAI. Set WHATSAPP_PROVIDER=mai and paste the session access token and webhook secret.
WHATSAPP_PROVIDER=wasender
MAI_API_URL=https://whatsmai.com/api/send-message
MAI_ACCESS_TOKEN=
MAI_ACCESS_TOKEN_FALLBACK=
MAI_WEBHOOK_SECRET=
MAI_WEBHOOK_SECRET_FALLBACK=
"""


def insert_after_signature(text, signature, hook):
    match = re.search(signature, text)
    if not match:
        return text, False
    start = match.end()
    window = text[start:start + 400]
    if 'MaiApiSend::enabled' in window:
        return text, False
    return text[:start] + hook + text[start:], True


def patch_php(root: pathlib.Path):
    changed = []
    mai = root / 'app/Services/Mai'
    mai.mkdir(parents=True, exist_ok=True)
    (mai / 'MaiApiSend.php').write_text(CLASS)
    changed.append('app/Services/Mai/MaiApiSend.php')
    hook = root / 'app/Http/Controllers/MaiHookController.php'
    if not hook.exists() or 'mai_webhook_secret_fallback' not in hook.read_text():
        hook.write_text(HOOK)
        changed.append('app/Http/Controllers/MaiHookController.php')

    service = root / 'app/Services/BeyondWasenderService.php'
    if service.exists():
        text = service.read_text()
        text, did = insert_after_signature(text, r'public function isConfigured\(\)\s*\{', '\n        if (\\App\\Services\\Mai\\MaiApiSend::enabled()) {\n            return true;\n        }\n')
        text2, did2 = insert_after_signature(text, r'public function sendTextRaw\([^)]*\)\s*\{', TEXT_HOOK)
        text3, did3 = insert_after_signature(text2, r'public function sendDocument\([^)]*\)\s*\{', DOC_HOOK)
        if did or did2 or did3 or text3 != service.read_text():
            service.write_text(text3)
            changed.append('app/Services/BeyondWasenderService.php')

    for name in ['WhatsAppService.php']:
        for path in (root / 'app').rglob(name):
            text = path.read_text()
            original = text
            text, _ = insert_after_signature(text, r'public function isConfigured\(\)\s*(?::\s*bool\s*)?\{', '\n        if (\\App\\Services\\Mai\\MaiApiSend::enabled()) {\n            return true;\n        }\n')
            needle = "$payload['to'] = $to;\n"
            if needle in text and 'MaiApiSend::send($payload)' not in text:
                text = text.replace(needle, needle + '''        if (\\App\\Services\\Mai\\MaiApiSend::enabled()) {
            $sent = \\App\\Services\\Mai\\MaiApiSend::send($payload);
            if (empty($sent['success'])) {
                return $this->failure(isset($sent['error']) ? $sent['error'] : 'Whats MAI did not send the message.', $to);
            }

            return [
                'success' => true,
                'status' => 'sent',
                'message_type' => $messageType,
                'error' => null,
                'phone_number' => $to,
                'provider_sid' => isset($sent['msg_id']) ? $sent['msg_id'] : null,
            ];
        }
''', 1)
            if text != original:
                path.write_text(text)
                changed.append(str(path.relative_to(root)))

    controller = root / 'app/Http/Controllers/Controller.php'
    if controller.exists():
        text = controller.read_text()
        original = text
        text, _ = insert_after_signature(
            text,
            r'function wasenderApiRequest\(\$method, \$path, \$payload = null\)\s*\{',
            '''
        if (\\App\\Services\\Mai\\MaiApiSend::enabled() && $path === '/send-message' && strtoupper($method) === 'POST') {
            $sent = \\App\\Services\\Mai\\MaiApiSend::send(is_array($payload) ? $payload : []);
            if (empty($sent['success'])) {
                throw new \\Exception(isset($sent['error']) ? $sent['error'] : 'Whats MAI did not send the message.');
            }

            return ['success' => true, 'data' => ['msgId' => isset($sent['msg_id']) ? $sent['msg_id'] : null]];
        }
''',
        )
        text, _ = insert_after_signature(
            text,
            r'function wasenderUploadLocalFile\(\$path\)\s*\{',
            '''
        if (\\App\\Services\\Mai\\MaiApiSend::enabled()) {
            $url = \\App\\Services\\Mai\\MaiApiSend::publish($path, basename($path));
            if ($url === '') {
                throw new \\Exception('The file could not be read.');
            }

            return $url;
        }
''',
        )
        if text != original:
            controller.write_text(text)
            changed.append('app/Http/Controllers/Controller.php')

    services = root / 'config/services.php'
    if services.exists():
        text = services.read_text()
        if 'mai_access_token' not in text:
            replaced = False
            for marker in ["'whatsapp' => [", "'wasender' => ["]:
                if marker in text:
                    text = text.replace(marker, marker + "\n" + CONFIG_KEYS, 1)
                    replaced = True
                    break
            if replaced:
                services.write_text(text)
                changed.append('config/services.php')

    csrf = root / 'app/Http/Middleware/VerifyCsrfToken.php'
    if csrf.exists():
        text = csrf.read_text()
        if 'hooks/mai' not in text and 'protected $except' in text:
            text = text.replace('protected $except = [', "protected $except = [\n        'hooks/mai',", 1)
            csrf.write_text(text)
            changed.append('app/Http/Middleware/VerifyCsrfToken.php')

    routes = root / 'routes/web.php'
    if routes.exists():
        text = routes.read_text()
        if 'hooks/mai' not in text:
            route = "Route::post('/hooks/mai', 'MaiHookController@receive');\n"
            if 'Illuminate\\Support\\Facades\\Route' in text or text.startswith('<?php'):
                text = text.replace('<?php\n', '<?php\n\n' + route, 1)
                routes.write_text(text)
                changed.append('routes/web.php')

    example = root / '.env.example'
    if example.exists():
        text = example.read_text()
        if 'MAI_ACCESS_TOKEN=' not in text:
            example.write_text(text.rstrip() + '\n' + ENV_BLOCK)
            changed.append('.env.example')

    return changed


if __name__ == '__main__':
    root = pathlib.Path(sys.argv[1])
    for item in patch_php(root):
        print(item)