@php
    $bars = [
        'Users' => (int) ($maiSummary['users'] ?? 0),
        'Active now' => (int) ($maiSummary['active'] ?? 0),
        'Connected' => (int) ($maiSummary['connected'] ?? 0),
        'Waiting' => (int) ($maiSummary['waiting'] ?? 0),
        'Signed in' => (int) ($maiSummary['signed_in'] ?? 0),
        'Paid' => (int) ($maiSummary['paid'] ?? 0),
        'Trials' => (int) ($maiSummary['trials'] ?? 0),
    ];
    $peak = max(1, max($bars));
    $selectedId = $maiPerson ? (int) $maiPerson['id'] : 0;
@endphp
<div class="wa-card">
    <h5>Whats MAI</h5>
    <p class="text-muted">Open a person to see that account. The bars are people, not messages.</p>
    <div style="display:grid;gap:8px;margin:12px 0 16px;">
        @foreach($bars as $label => $count)
            <div style="display:grid;grid-template-columns:110px 1fr 36px;gap:8px;align-items:center;">
                <span>{{ $label }}</span>
                <span style="display:block;height:14px;background:#e8eef8;border-radius:999px;overflow:hidden;">
                    <span style="display:block;height:100%;width:{{ (int) round(($count / $peak) * 100) }}%;background:#0b3f90;border-radius:999px;"></span>
                </span>
                <strong>{{ $count }}</strong>
            </div>
        @endforeach
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px;">
        @forelse($maiPeople as $row)
            <a href="{{ route('whatsapp.index', array_merge(request()->except('mai'), ['mai' => $row['id']])) }}"
               style="display:inline-block;border-radius:999px;padding:6px 12px;text-decoration:none;border:1px solid {{ $selectedId === (int) $row['id'] ? '#0b3f90' : '#c5d0e4' }};background:{{ $selectedId === (int) $row['id'] ? '#0b3f90' : '#fff' }};color:{{ $selectedId === (int) $row['id'] ? '#fff' : '#0b3f90' }};">
                {{ $row['name'] }}
            </a>
        @empty
            <p class="text-muted mb-0">No Whats MAI accounts yet.</p>
        @endforelse
    </div>
    @if($maiPerson)
        <div style="margin-top:16px;padding-top:12px;border-top:1px solid #e8eef8;">
            <h5 style="margin-bottom:4px;">{{ $maiPerson['name'] }}</h5>
            <p class="mb-1">{{ $maiPerson['phone'] ?: 'No phone' }} · {{ $maiPerson['plan'] }} · {{ $maiPerson['plan_status'] }}</p>
            @forelse($maiPerson['sessions'] as $session)
                <p class="mb-1">Session {{ $session['id'] }} · {{ $session['public_id'] }} · {{ $session['worker'] }} · {{ $session['phone'] }} · {{ $session['connection'] }}</p>
            @empty
                <p class="text-muted mb-0">No session yet.</p>
            @endforelse
            <p class="mb-0"><a href="{{ route('whatsapp.mai.dashboard', ['account' => $maiPerson['id']]) }}">Open this account</a></p>
        </div>
    @endif
</div>
