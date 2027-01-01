@extends(!empty($clientBook) ? 'whatsapp_hub.customer_shell' : 'layout.main')

@section('content')
@php $anTab = 'announcements.index'; @endphp
<section class="forms">
    <div class="container-fluid an-shell">
        @if(empty($clientBook))
            @include('announcement_manager.partials.tabs')
        @endif
        <div class="mb-4">
            <h1 class="an-title">Campaign {{ $item->reference }}</h1>
            <p class="an-subtitle">{{ $item->subject }} · {{ $item->campaign_status ?: $item->status }}</p>
            @if($item->campaign_note)
                <p class="text-muted">{{ $item->campaign_note }}</p>
            @endif
        </div>
        @if(session('message'))
            <div class="alert alert-success">{{ session('message') }}</div>
        @endif
        <div class="an-page-card">
            <div class="table-responsive">
                <table class="table mb-3">
                    <tbody>
                        <tr><th>Selected contacts</th><td>{{ number_format($progress['selected']) }}</td></tr>
                        <tr><th>Eligible recipients</th><td>{{ number_format($progress['eligible']) }}</td></tr>
                        <tr><th>Queued</th><td>{{ number_format($progress['queued']) }}</td></tr>
                        <tr><th>Sent</th><td>{{ number_format($progress['sent']) }}</td></tr>
                        <tr><th>Failed</th><td>{{ number_format($progress['failed']) }}</td></tr>
                        <tr><th>Excluded</th><td>{{ number_format($progress['excluded']) }}</td></tr>
                        <tr><th>Send parts</th><td>Part {{ (int) ($progress['part'] ?? 1) }} of {{ (int) ($progress['parts'] ?? 1) }} · {{ (int) ($progress['part_size'] ?? 50) }} messages per part</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="progress mb-2" style="height:18px;">
                <div class="progress-bar" role="progressbar" style="width:{{ (int) $progress['percent'] }}%;">{{ (int) $progress['percent'] }}%</div>
            </div>
            <p>Estimated completion: {{ $progress['eta'] }}</p>
            @if(!empty($progress['rest_seconds']))
                <p class="text-muted">Safety pause: {{ (int) $progress['rest_seconds'] }} seconds before the next part.</p>
            @endif
            <form method="POST" action="{{ !empty($clientBook) ? route('whatsapp.mai.announcements.campaign.action', $item->id) : route('announcements.campaign.action', $item->id) }}" class="d-flex flex-wrap" style="gap:8px;">
                @csrf
                <button class="an-btn-outline" name="action" value="pause">Pause</button>
                <button class="an-btn-outline" name="action" value="resume">Resume</button>
                <button class="an-btn-outline" name="action" value="cancel">Cancel</button>
                <button class="an-btn-primary" name="action" value="retry">Retry eligible failed messages</button>
            </form>
        </div>
        <div class="an-page-card">
            <h5>Delivery report</h5>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Number</th><th>Name</th><th>Status</th><th>Attempts</th><th>Detail</th></tr>
                    </thead>
                    <tbody>
                        @forelse($report as $row)
                            <tr>
                                <td>+{{ $row->phone }}</td>
                                <td>{{ $row->name }}</td>
                                <td>{{ $row->status }}</td>
                                <td>{{ $row->attempts }}</td>
                                <td>{{ $row->error ?: ($row->sent_at ?: '—') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No delivery rows yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@if(in_array((string) $item->campaign_status, ['queued', 'sending'], true))
<script>setTimeout(function () { window.location.reload(); }, 15000);</script>
@endif
@endsection
