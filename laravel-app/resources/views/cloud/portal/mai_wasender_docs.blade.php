<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wasender guide · Whats MAI</title>
    <meta name="description" content="Send WhatsApp through WasenderApi from PHP, JavaScript, Python, C#, or Java. Same HTTPS call in every language.">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #071428;
            color: #f4efe4;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
        }
        a { color: #e2b657; }
        .wrap { width: min(980px, calc(100% - 32px)); margin: 0 auto; }
        header {
            position: sticky; top: 0; z-index: 5;
            background: rgba(7, 20, 40, .92);
            border-bottom: 1px solid rgba(226, 182, 87, .18);
            backdrop-filter: blur(10px);
        }
        .bar { display: flex; align-items: center; gap: 16px; min-height: 68px; }
        .brand { color: inherit; text-decoration: none; font-weight: 800; letter-spacing: -.03em; }
        .bar span { margin-left: auto; color: #c5cddd; font-size: 14px; }
        h1 { margin: 28px 0 8px; font-size: clamp(34px, 5vw, 52px); letter-spacing: -.04em; line-height: 1; }
        h1 em { font-style: normal; color: #e2b657; }
        .lead { color: #c5cddd; max-width: 680px; margin: 0; }
        .steps { display: grid; gap: 10px; margin: 28px 0; }
        .step { display: grid; grid-template-columns: 42px 1fr; gap: 12px; align-items: start; background: #102445; border: 1px solid rgba(226, 182, 87, .18); border-radius: 16px; padding: 14px; }
        .num { width: 42px; height: 42px; border-radius: 50%; display: grid; place-items: center; border: 1px solid #e2b657; color: #e2b657; font-weight: 800; }
        .step strong { display: block; }
        .step p { margin: 4px 0 0; color: #c5cddd; font-size: 14px; }
        h2 { margin: 36px 0 8px; font-size: 28px; letter-spacing: -.03em; }
        .note { color: #c5cddd; margin: 0 0 14px; }
        code, pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        .inline { color: #f4efe4; background: #102445; padding: 1px 6px; border-radius: 6px; }
        .shell {
            margin: 14px 0 8px;
            border: 1px solid rgba(61, 220, 132, .45);
            border-radius: 18px;
            background: #12151c;
            overflow: hidden;
            box-shadow: 0 18px 50px rgba(0, 0, 0, .28);
        }
        .tabs { display: flex; gap: 6px; padding: 12px 12px 0; background: #171b24; overflow-x: auto; }
        .tabs button {
            border: 0; background: transparent; color: #b7c0d0;
            border-radius: 10px 10px 0 0; padding: 10px 16px; font-weight: 800; cursor: pointer;
        }
        .tabs button.is-on { background: #3ddc84; color: #06210f; }
        .codebox { position: relative; }
        pre {
            margin: 0; padding: 18px 18px 20px; min-height: 220px;
            color: #e8edf5; font-size: 13.5px; line-height: 1.55; overflow: auto;
        }
        .cmt { color: #3ddc84; }
        .str { color: #f0a36b; }
        .key { color: #8eb6ff; }
        .copy {
            position: absolute; top: 10px; right: 10px;
            border: 0; border-radius: 8px; background: #2a3140; color: #f4efe4;
            width: 34px; height: 34px; cursor: pointer; font-size: 16px;
        }
        .langs { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 6px; }
        .langs i {
            display: inline-grid; place-items: center; min-width: 36px; height: 28px; padding: 0 6px;
            border-radius: 7px; background: #102445; color: #f4efe4; font-style: normal; font-size: 11px; font-weight: 800;
        }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 20px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid rgba(226, 182, 87, .18); vertical-align: top; }
        th { color: #e2b657; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; }
        .cards { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .card { background: #102445; border: 1px solid rgba(226, 182, 87, .18); border-radius: 16px; padding: 14px 16px; }
        .card h3 { margin: 0 0 6px; font-size: 16px; }
        .card p, .card li { color: #c5cddd; font-size: 14px; }
        footer { padding: 28px 0 48px; color: #9aa6bd; }
        @media (max-width: 720px) {
            .cards { grid-template-columns: 1fr; }
            .bar span { display: none; }
        }
    </style>
</head>
<body>
@php
$samples = [
    'text' => [
        'php' => <<<'CODE'
<?php
use GuzzleHttp\Client;

// Your API key for authentication
$apiKey = 'your_api_key_here';

// Example of sending a text message
$response = (new Client())->post('https://wasenderapi.com/api/send-message', [
    'headers' => [
        // Authorization header with Bearer token
        'Authorization' => 'Bearer ' . $apiKey,
        'Accept' => 'application/json',
    ],
    'json' => [
        // Recipient and message content
        'to' => '+1234567890',
        'text' => 'Hello from WasenderApi!'
    ]
]);

$body = json_decode((string) $response->getBody(), true);
if ($response->getStatusCode() >= 400 || empty($body['success'])) {
    throw new RuntimeException($body['message'] ?? 'Wasender refused the message');
}
$msgId = $body['data']['msgId'];
CODE
        ,
        'js' => <<<'CODE'
const apiKey = 'your_api_key_here';

// Example of sending a text message
const response = await fetch('https://wasenderapi.com/api/send-message', {
  method: 'POST',
  headers: {
    // Authorization header with Bearer token
    'Authorization': 'Bearer ' + apiKey,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    // Recipient and message content
    to: '+1234567890',
    text: 'Hello from WasenderApi!'
  })
});

const body = await response.json();
if (!response.ok || body.success !== true) {
  throw new Error(body.message || 'Wasender refused the message');
}
const msgId = body.data.msgId;
CODE
        ,
        'python' => <<<'CODE'
import requests

# Your API key for authentication
api_key = "your_api_key_here"

# Example of sending a text message
response = requests.post(
    "https://wasenderapi.com/api/send-message",
    headers={
        # Authorization header with Bearer token
        "Authorization": "Bearer " + api_key,
        "Accept": "application/json",
    },
    json={
        # Recipient and message content
        "to": "+1234567890",
        "text": "Hello from WasenderApi!",
    },
)

body = response.json()
if not response.ok or body.get("success") is not True:
    raise RuntimeError(body.get("message") or "Wasender refused the message")
msg_id = body["data"]["msgId"]
CODE
        ,
        'csharp' => <<<'CODE'
using System.Net.Http;
using System.Text;
using System.Text.Json;

// Your API key for authentication
var apiKey = "your_api_key_here";

using var client = new HttpClient();
client.DefaultRequestHeaders.Add("Authorization", "Bearer " + apiKey);
client.DefaultRequestHeaders.Add("Accept", "application/json");

// Example of sending a text message
var payload = new { to = "+1234567890", text = "Hello from WasenderApi!" };
var content = new StringContent(
    JsonSerializer.Serialize(payload),
    Encoding.UTF8,
    "application/json"
);
var response = await client.PostAsync(
    "https://wasenderapi.com/api/send-message",
    content
);
var body = await response.Content.ReadAsStringAsync();
CODE
        ,
        'java' => <<<'CODE'
HttpRequest request = HttpRequest.newBuilder()
    .uri(URI.create("https://wasenderapi.com/api/send-message"))
    // Authorization header with Bearer token
    .header("Authorization", "Bearer " + apiKey)
    .header("Accept", "application/json")
    .header("Content-Type", "application/json")
    // Recipient and message content
    .POST(HttpRequest.BodyPublishers.ofString(
        "{\"to\":\"+1234567890\",\"text\":\"Hello from WasenderApi!\"}"
    ))
    .build();

HttpResponse<String> response = HttpClient.newHttpClient()
    .send(request, HttpResponse.BodyHandlers.ofString());
CODE
    ],
    'upload' => [
        'php' => <<<'CODE'
<?php
$bytes = file_get_contents('/path/to/photo.jpg');

$response = (new Client())->post('https://wasenderapi.com/api/upload', [
    'headers' => [
        'Authorization' => 'Bearer ' . $apiKey,
        'Accept' => 'application/json',
        'Content-Type' => 'image/jpeg',
    ],
    'body' => $bytes,
]);

$uploaded = json_decode((string) $response->getBody(), true);
$publicUrl = $uploaded['publicUrl'];
CODE
        ,
        'js' => <<<'CODE'
const bytes = await fs.readFile('/path/to/photo.jpg');

const response = await fetch('https://wasenderapi.com/api/upload', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer ' + apiKey,
    'Accept': 'application/json',
    'Content-Type': 'image/jpeg'
  },
  body: bytes
});

const uploaded = await response.json();
const publicUrl = uploaded.publicUrl;
CODE
        ,
        'python' => <<<'CODE'
with open("/path/to/photo.jpg", "rb") as handle:
    raw = handle.read()

response = requests.post(
    "https://wasenderapi.com/api/upload",
    headers={
        "Authorization": "Bearer " + api_key,
        "Accept": "application/json",
        "Content-Type": "image/jpeg",
    },
    data=raw,
)
public_url = response.json()["publicUrl"]
CODE
        ,
        'csharp' => <<<'CODE'
var bytes = await File.ReadAllBytesAsync("/path/to/photo.jpg");
using var upload = new ByteArrayContent(bytes);
upload.Headers.ContentType = new MediaTypeHeaderValue("image/jpeg");

var response = await client.PostAsync(
    "https://wasenderapi.com/api/upload",
    upload
);
var uploaded = await response.Content.ReadAsStringAsync();
CODE
        ,
        'java' => <<<'CODE'
byte[] bytes = Files.readAllBytes(Path.of("/path/to/photo.jpg"));

HttpRequest request = HttpRequest.newBuilder()
    .uri(URI.create("https://wasenderapi.com/api/upload"))
    .header("Authorization", "Bearer " + apiKey)
    .header("Accept", "application/json")
    .header("Content-Type", "image/jpeg")
    .POST(HttpRequest.BodyPublishers.ofByteArray(bytes))
    .build();

HttpResponse<String> response = HttpClient.newHttpClient()
    .send(request, HttpResponse.BodyHandlers.ofString());
CODE
    ],
    'image' => [
        'php' => <<<'CODE'
$response = (new Client())->post('https://wasenderapi.com/api/send-message', [
    'headers' => [
        'Authorization' => 'Bearer ' . $apiKey,
        'Accept' => 'application/json',
    ],
    'json' => [
        'to' => '+1234567890',
        'text' => 'Check out this image!',
        'imageUrl' => $publicUrl,
    ],
]);
CODE
        ,
        'js' => <<<'CODE'
const response = await fetch('https://wasenderapi.com/api/send-message', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer ' + apiKey,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    to: '+1234567890',
    text: 'Check out this image!',
    imageUrl: publicUrl
  })
});
CODE
        ,
        'python' => <<<'CODE'
response = requests.post(
    "https://wasenderapi.com/api/send-message",
    headers={
        "Authorization": "Bearer " + api_key,
        "Accept": "application/json",
    },
    json={
        "to": "+1234567890",
        "text": "Check out this image!",
        "imageUrl": public_url,
    },
)
CODE
        ,
        'csharp' => <<<'CODE'
var payload = new {
    to = "+1234567890",
    text = "Check out this image!",
    imageUrl = publicUrl
};
var content = new StringContent(
    JsonSerializer.Serialize(payload),
    Encoding.UTF8,
    "application/json"
);
var response = await client.PostAsync(
    "https://wasenderapi.com/api/send-message",
    content
);
CODE
        ,
        'java' => <<<'CODE'
String json = "{\"to\":\"+1234567890\",\"text\":\"Check out this image!\",\"imageUrl\":\""
    + publicUrl + "\"}";

HttpRequest request = HttpRequest.newBuilder()
    .uri(URI.create("https://wasenderapi.com/api/send-message"))
    .header("Authorization", "Bearer " + apiKey)
    .header("Accept", "application/json")
    .header("Content-Type", "application/json")
    .POST(HttpRequest.BodyPublishers.ofString(json))
    .build();
CODE
    ],
    'webhook' => [
        'php' => <<<'CODE'
$secret = getenv('WASENDER_WEBHOOK_SECRET');
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$raw = file_get_contents('php://input');
$hmac = hash_hmac('sha256', $raw, $secret);
$signed = stripos($signature, 'sha256=') === 0 ? substr($signature, 7) : $signature;

$valid = $secret !== '' && $signature !== '' && (
    hash_equals($secret, $signature) || hash_equals($hmac, $signed)
);
if (!$valid) {
    http_response_code(401);
    exit;
}

http_response_code(200);
$event = json_decode($raw, true);
CODE
        ,
        'js' => <<<'CODE'
const crypto = require('crypto');

function validSignature(raw, signature, secret) {
  if (!secret || !signature) return false;
  if (signature === secret) return true;
  const signed = signature.startsWith('sha256=') ? signature.slice(7) : signature;
  const hmac = crypto.createHmac('sha256', secret).update(raw).digest('hex');
  return crypto.timingSafeEqual(Buffer.from(hmac), Buffer.from(signed));
}

app.post('/webhook', express.raw({ type: 'application/json' }), (req, res) => {
  const raw = req.body.toString('utf8');
  if (!validSignature(raw, req.get('X-Webhook-Signature'), process.env.WASENDER_WEBHOOK_SECRET)) {
    return res.status(401).json({ error: 'Invalid signature' });
  }
  res.status(200).json({ received: true });
  const event = JSON.parse(raw);
});
CODE
        ,
        'python' => <<<'CODE'
import hashlib
import hmac
import os

secret = os.environ["WASENDER_WEBHOOK_SECRET"]
signature = request.headers.get("X-Webhook-Signature", "")
raw = request.get_data()
signed = signature[7:] if signature.lower().startswith("sha256=") else signature
digest = hmac.new(secret.encode(), raw, hashlib.sha256).hexdigest()
valid = signature != "" and (hmac.compare_digest(secret, signature) or hmac.compare_digest(digest, signed))
if not valid:
    return ("", 401)

return ("", 200)
CODE
        ,
        'csharp' => <<<'CODE'
var secret = Environment.GetEnvironmentVariable("WASENDER_WEBHOOK_SECRET");
var signature = Request.Headers["X-Webhook-Signature"].ToString();
using var reader = new StreamReader(Request.Body);
var raw = await reader.ReadToEndAsync();
var signed = signature.StartsWith("sha256=") ? signature.Substring(7) : signature;

using var hmac = new HMACSHA256(Encoding.UTF8.GetBytes(secret));
var digest = BitConverter.ToString(hmac.ComputeHash(Encoding.UTF8.GetBytes(raw)))
    .Replace("-", "").ToLowerInvariant();
var valid = signature == secret || digest == signed;
if (!valid) return Unauthorized();
return Ok();
CODE
        ,
        'java' => <<<'CODE'
String secret = System.getenv("WASENDER_WEBHOOK_SECRET");
String signature = request.getHeader("X-Webhook-Signature");
String raw = request.body();
String signed = signature != null && signature.startsWith("sha256=")
    ? signature.substring(7) : signature;

Mac mac = Mac.getInstance("HmacSHA256");
mac.init(new SecretKeySpec(secret.getBytes(StandardCharsets.UTF_8), "HmacSHA256"));
String digest = javax.xml.bind.DatatypeConverter.printHexBinary(
    mac.doFinal(raw.getBytes(StandardCharsets.UTF_8))
).toLowerCase();
boolean valid = secret.equals(signature) || digest.equals(signed);
if (!valid) {
    response.setStatus(401);
    return;
}
response.setStatus(200);
CODE
    ],
];
@endphp

<header>
    <div class="wrap bar">
        <a class="brand" href="{{ url('/') }}">Whats MAI</a>
        <span>Wasender implementation</span>
    </div>
</header>
<main class="wrap">
    <h1>Send WhatsApp <em>from any language</em></h1>
    <p class="lead">WasenderApi is one HTTPS call. PHP, JavaScript, Python, C#, and Java send the same request. The API key belongs to one linked WhatsApp session, and messages leave from that number.</p>

    <div class="steps">
        <div class="step"><div class="num">1</div><div><strong>Link the WhatsApp number</strong><p>In Wasender, create a session and connect the phone with the QR code or the pairing code. The session has to stay connected.</p></div></div>
        <div class="step"><div class="num">2</div><div><strong>Keep the API key on the server</strong><p>Copy the session API key into the server environment. A browser, a mobile app, or a git repository must not contain it.</p></div></div>
        <div class="step"><div class="num">3</div><div><strong>POST <span class="inline">/api/send-message</span></strong><p>Send <span class="inline">Authorization: Bearer</span> plus JSON <span class="inline">to</span> and <span class="inline">text</span>. <span class="inline">to</span> is E.164, with the country code and a leading plus. It can also be a WhatsApp handle, a group id ending in <span class="inline">@g.us</span>, or a channel id.</p></div></div>
        <div class="step"><div class="num">4</div><div><strong>Read <span class="inline">success</span> and <span class="inline">data.msgId</span></strong><p>A send worked when the HTTP status is 2xx and the JSON field <span class="inline">success</span> is true. Store <span class="inline">data.msgId</span>. <span class="inline">status</span> comes back as <span class="inline">in_progress</span> while WhatsApp is still delivering it.</p></div></div>
    </div>

    <h2>Send a text message</h2>
    <p class="note">Base URL <span class="inline">https://wasenderapi.com/api</span>. The same path is documented at <span class="inline">https://www.wasenderapi.com/api</span>. Pick the language your app already uses. The button copies the sample.</p>
    <div class="shell" data-sample="text">
        <div class="tabs" role="tablist">
            <button type="button" class="is-on" data-lang="php">PHP</button>
            <button type="button" data-lang="js">JS</button>
            <button type="button" data-lang="python">Python</button>
            <button type="button" data-lang="csharp">C#</button>
            <button type="button" data-lang="java">Java</button>
        </div>
        <div class="codebox">
            <button class="copy" type="button" aria-label="Copy">⧉</button>
            <pre><code>{{ $samples['text']['php'] }}</code></pre>
        </div>
    </div>
    <div class="langs" aria-hidden="true">
        <i>JS</i><i>C</i><i>TS</i><i>PY</i><i>KT</i><i>Java</i><i>PHP</i><i>C#</i><i>Ruby</i><i>Go</i><i>Lua</i><i>Swift</i>
    </div>
    <p class="note">The request is the same in those languages too: POST JSON, Bearer token, and read <span class="inline">data.msgId</span>.</p>

    <h2>Files</h2>
    <p class="note">Upload the bytes first. Wasender returns a <span class="inline">publicUrl</span> that stays available for 24 hours. Send that URL. A localhost address, or a file Wasender cannot download, will not arrive on WhatsApp.</p>
    <div class="shell" data-sample="upload">
        <div class="tabs" role="tablist">
            <button type="button" data-lang="php">PHP</button>
            <button type="button" data-lang="js">JS</button>
            <button type="button" data-lang="python">Python</button>
            <button type="button" data-lang="csharp">C#</button>
            <button type="button" data-lang="java">Java</button>
        </div>
        <div class="codebox">
            <button class="copy" type="button" aria-label="Copy">⧉</button>
            <pre><code>{{ $samples['upload']['php'] }}</code></pre>
        </div>
    </div>
    <p class="note">The upload body is the raw file, and <span class="inline">Content-Type</span> is the real mime type. <span class="inline">application/octet-stream</span> is rejected. A JSON body also works: <span class="inline">{ "base64": "data:image/jpeg;base64,..." }</span>.</p>

    <table>
        <thead><tr><th>Kind</th><th>Send fields</th><th>What Wasender accepts</th></tr></thead>
        <tbody>
            <tr><td>Image</td><td><code>imageUrl</code>, optional <code>text</code></td><td>JPEG or PNG, up to 5 MB on the image send</td></tr>
            <tr><td>Video</td><td><code>videoUrl</code>, optional <code>text</code></td><td>MP4 or 3GPP, up to 50 MB</td></tr>
            <tr><td>Document</td><td><code>documentUrl</code>, optional <code>text</code> and <code>fileName</code></td><td>PDF, DOCX, XLSX, and other documents, up to 100 MB</td></tr>
            <tr><td>Audio</td><td><code>audioUrl</code></td><td>AAC, MP3, OGG, or AMR, up to 16 MB. WhatsApp shows it as a voice note</td></tr>
        </tbody>
    </table>
    <p class="note">The upload endpoint itself allows images up to 16 MB, video 50 MB, audio 16 MB, documents 100 MB, and WebP stickers 5 MB. For an image that should appear as a photo, stay inside the JPEG or PNG 5 MB send rule. The file bytes are also checked against the mime type you declare.</p>

    <h2>Send the uploaded image</h2>
    <div class="shell" data-sample="image">
        <div class="tabs" role="tablist">
            <button type="button" data-lang="php">PHP</button>
            <button type="button" data-lang="js">JS</button>
            <button type="button" data-lang="python">Python</button>
            <button type="button" data-lang="csharp">C#</button>
            <button type="button" data-lang="java">Java</button>
        </div>
        <div class="codebox">
            <button class="copy" type="button" aria-label="Copy">⧉</button>
            <pre><code>{{ $samples['image']['php'] }}</code></pre>
        </div>
    </div>
    <p class="note">A document uses <span class="inline">documentUrl</span> and <span class="inline">fileName</span>. A video uses <span class="inline">videoUrl</span>. A voice note uses <span class="inline">audioUrl</span>. Caption text, when you have it, is the <span class="inline">text</span> field on that same request.</p>

    <h2>Pace, timeouts, and edits</h2>
    <div class="cards">
        <article class="card">
            <h3>One message every 5 seconds</h3>
            <p>Wasender account protection refuses sends that are too close together. Wait until the request finishes, then wait 5 seconds before the next recipient or the next attachment.</p>
        </article>
        <article class="card">
            <h3>A timeout is not a failure</h3>
            <p>If the connection drops after the request left your server, WhatsApp may already have the message. Send it again and the person receives it twice. Retry only when the connection never left your server.</p>
        </article>
        <article class="card">
            <h3>Change or remove a message</h3>
            <p><span class="inline">PUT /api/messages/{msgId}</span> with <span class="inline">{ "text": "..." }</span> edits it. <span class="inline">DELETE /api/messages/{msgId}</span> removes it for everyone. <span class="inline">msgId</span> is the number from <span class="inline">data.msgId</span>, and WhatsApp accepts this only for a short time.</p>
        </article>
        <article class="card">
            <h3>A number that is not on WhatsApp</h3>
            <p>When the error says the JID does not exist, stop sending to that number. Repeating the call will not create a WhatsApp account.</p>
        </article>
    </div>

    <h2>Receive messages</h2>
    <p class="note">In the session settings, set an HTTPS webhook URL and a webhook secret. Wasender posts JSON and sends your secret in <span class="inline">X-Webhook-Signature</span>. Answer 200 as soon as the signature matches, then do the slow work. Compare the header with the secret. Also accept an HMAC-SHA256 hex of the raw body, with or without a <span class="inline">sha256=</span> prefix.</p>
    <div class="shell" data-sample="webhook">
        <div class="tabs" role="tablist">
            <button type="button" data-lang="php">PHP</button>
            <button type="button" data-lang="js">JS</button>
            <button type="button" data-lang="python">Python</button>
            <button type="button" data-lang="csharp">C#</button>
            <button type="button" data-lang="java">Java</button>
        </div>
        <div class="codebox">
            <button class="copy" type="button" aria-label="Copy">⧉</button>
            <pre><code>{{ $samples['webhook']['php'] }}</code></pre>
        </div>
    </div>
    <table>
        <thead><tr><th>Field</th><th>Use it for</th></tr></thead>
        <tbody>
            <tr><td><code>event</code></td><td><code>messages.received</code> or <code>messages.upsert</code> for a new message, <code>message.sent</code> when yours went out, <code>messages.update</code> for delivery, <code>session.status</code> when the link drops</td></tr>
            <tr><td><code>data.messages.messageBody</code></td><td>The text, including a caption. Read this field instead of guessing between conversation and extended text</td></tr>
            <tr><td><code>data.messages.key.cleanedSenderPn</code></td><td>The sender’s phone in a private chat</td></tr>
            <tr><td><code>data.messages.key.cleanedParticipantPn</code></td><td>The sender’s phone when the chat is a group</td></tr>
            <tr><td><code>data.messages.key.remoteJid</code></td><td>The chat id. This is often a linked id ending in <code>@lid</code>, so it is not the phone number</td></tr>
            <tr><td><code>data.messages.key.id</code></td><td>The provider message id. Store it and ignore a second delivery of the same event</td></tr>
            <tr><td><code>data.messages.message</code></td><td>Media lives under <code>imageMessage</code>, <code>videoMessage</code>, <code>audioMessage</code>, or <code>documentMessage</code>. Wasender can decrypt that file for you; use the decrypt-media call in their docs</td></tr>
        </tbody>
    </table>

    <h2>Session reads</h2>
    <p class="note">The same Bearer token can read the linked session. These are GET requests with <span class="inline">Accept: application/json</span> and no body.</p>
    <table>
        <thead><tr><th>Call</th><th>Returns</th></tr></thead>
        <tbody>
            <tr><td><code>GET /api/user</code></td><td>The linked account. The phone is the leading digits of <code>data.id</code></td></tr>
            <tr><td><code>GET /api/contacts/{digits}</code></td><td>A saved name in <code>name</code>, <code>notify</code>, or <code>verifiedName</code>. <code>digits</code> is the phone with no plus</td></tr>
            <tr><td><code>GET /api/groups</code></td><td>Groups for that session. Add <code>?paginated=true&amp;page=1&amp;limit=50</code> when the list is long. A group id ends in <code>@g.us</code></td></tr>
            <tr><td><code>GET /api/groups/invite/{code}</code></td><td>The group behind an invite link from <code>chat.whatsapp.com</code></td></tr>
        </tbody>
    </table>
    <p class="note">Official reference: <a href="https://wasenderapi.com/api-docs/messages/send-text-message">send text</a>, <a href="https://wasenderapi.com/api-docs/messages/upload-media-file">upload</a>, <a href="https://wasenderapi.com/api-docs/webhooks/webhook-setup">webhooks</a>.</p>
</main>
<footer>
    <div class="wrap"><a href="{{ url('/') }}">Whats MAI</a> · the key in these samples is a placeholder</div>
</footer>
<script>
(function () {
    var samples = @json($samples);
    var words = {
        php: ['use', 'new', 'if', 'throw', 'empty', 'getenv', 'exit'],
        js: ['const', 'await', 'if', 'throw', 'new', 'function', 'return', 'require'],
        python: ['import', 'with', 'as', 'if', 'not', 'raise', 'or', 'return', 'def'],
        csharp: ['using', 'var', 'new', 'await', 'if', 'return'],
        java: ['new', 'if', 'return']
    };
    var lang = 'php';

    function esc(value) {
        return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function highlight(code, language) {
        var keys = {};
        (words[language] || []).forEach(function (word) { keys[word] = true; });
        var out = '';
        var i = 0;
        while (i < code.length) {
            if (code.substr(i, 2) === '//' || (code.charAt(i) === '#' && (i === 0 || code.charAt(i - 1) === '\n'))) {
                var end = code.indexOf('\n', i);
                if (end < 0) end = code.length;
                out += '<span class="cmt">' + esc(code.slice(i, end)) + '</span>';
                i = end;
                continue;
            }
            var quote = code.charAt(i);
            if (quote === '"' || quote === "'") {
                var j = i + 1;
                while (j < code.length && code.charAt(j) !== quote && code.charAt(j) !== '\n') {
                    if (code.charAt(j) === '\\') j += 1;
                    j += 1;
                }
                if (j < code.length && code.charAt(j) === quote) j += 1;
                out += '<span class="str">' + esc(code.slice(i, j)) + '</span>';
                i = j;
                continue;
            }
            if (/[A-Za-z_]/.test(code.charAt(i))) {
                var k = i + 1;
                while (k < code.length && /[A-Za-z0-9_]/.test(code.charAt(k))) k += 1;
                var word = code.slice(i, k);
                out += keys[word] ? '<span class="key">' + esc(word) + '</span>' : esc(word);
                i = k;
                continue;
            }
            out += esc(code.charAt(i));
            i += 1;
        }
        return out;
    }

    function paint() {
        var blocks = document.querySelectorAll('[data-sample]');
        for (var n = 0; n < blocks.length; n++) {
            var name = blocks[n].getAttribute('data-sample');
            var code = samples[name][lang] || '';
            blocks[n].querySelector('code').innerHTML = highlight(code, lang);
            blocks[n].setAttribute('data-plain', code);
            var buttons = blocks[n].querySelectorAll('.tabs button');
            for (var b = 0; b < buttons.length; b++) {
                buttons[b].className = buttons[b].getAttribute('data-lang') === lang ? 'is-on' : '';
            }
        }
    }

    document.addEventListener('click', function (event) {
        var tab = event.target.closest ? event.target.closest('[data-lang]') : null;
        if (tab) {
            lang = tab.getAttribute('data-lang');
            paint();
            return;
        }
        var copy = event.target.closest ? event.target.closest('.copy') : null;
        if (!copy) return;
        var shell = copy.closest('[data-sample]');
        var text = shell.getAttribute('data-plain') || '';
        var done = function () { copy.textContent = '✓'; setTimeout(function () { copy.textContent = '⧉'; }, 1200); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done);
            return;
        }
        var area = document.createElement('textarea');
        area.value = text;
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        document.body.removeChild(area);
        done();
    });

    paint();
})();
</script>
</body>
</html>
