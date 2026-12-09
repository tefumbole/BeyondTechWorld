<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Security incident</title>
    <meta name="robots" content="noindex">
</head>
<body>
    <h1>{{ $label }}</h1>
    <p>Platform: {{ $incident['platform'] ?? '' }}</p>
    <p>Environment: {{ $incident['environment'] ?? '' }}</p>
    <p>Severity: {{ $incident['severity'] ?? '' }}</p>
    <p>Time: {{ $incident['time'] ?? '' }}</p>
    <p>Incident: {{ $incident['incident_id'] ?? '' }}</p>
    <p>Count in this window: {{ $incident['count'] ?? '' }}</p>
    <p>WhatsApp confirmed: {{ !empty($incident['whatsapp_ok']) ? 'yes' : 'no' }}</p>
    <p>Fallback recorded: {{ !empty($incident['fallback_ok']) ? 'yes' : 'no' }}</p>
</body>
</html>
