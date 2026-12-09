<?php

namespace App\Http\Controllers;

use App\Security\SecurityAlertStore;
use App\Security\SecurityAlertText;
use Illuminate\Support\Facades\Auth;

class SecurityIncidentController extends Controller
{
    public function show($incident)
    {
        $user = Auth::user();
        if (! $user || ! in_array((int) $user->role_id, [1, 2], true)) {
            abort(403);
        }
        $row = (new SecurityAlertStore(storage_path('app/security-alerts')))->find($incident);
        if (! $row) {
            abort(404);
        }
        $labels = SecurityAlertText::labels();
        $type = isset($row['type']) ? (string) $row['type'] : '';

        return view('security.incident', [
            'incident' => $row,
            'label' => isset($labels[$type]) ? $labels[$type] : 'security event',
        ]);
    }
}
