<div class="mai-choice">
    @if(empty($campaignItem) || empty($campaignProgress))
        <p class="mai-hint">That campaign is not on this account.</p>
    @else
        <p><strong>{{ $campaignItem->reference }}</strong> · {{ $campaignItem->campaign_status ?: $campaignItem->status }}</p>
        @if($campaignItem->campaign_note)
            <p class="mai-hint">{{ $campaignItem->campaign_note }}</p>
        @endif
        <p>Selected contacts {{ number_format($campaignProgress['selected']) }}</p>
        <p>Eligible recipients {{ number_format($campaignProgress['eligible']) }}</p>
        <p>Queued {{ number_format($campaignProgress['queued']) }}</p>
        <p>Sent {{ number_format($campaignProgress['sent']) }}</p>
        <p>Failed {{ number_format($campaignProgress['failed']) }}</p>
        <p>Excluded {{ number_format($campaignProgress['excluded']) }}</p>
        <p>Part {{ (int) ($campaignProgress['part'] ?? 1) }} of {{ (int) ($campaignProgress['parts'] ?? 1) }} · {{ (int) ($campaignProgress['part_size'] ?? 50) }} messages per part</p>
        <p>Progress {{ (int) $campaignProgress['percent'] }}% · {{ $campaignProgress['eta'] }}</p>
        @if(!empty($campaignProgress['rest_seconds']))
            <p class="mai-hint">Safety pause: {{ (int) $campaignProgress['rest_seconds'] }} seconds before the next part.</p>
        @endif
        <form method="POST" action="{{ route('whatsapp.mai.announcements.campaign.action', $campaignItem->id) }}">
            @csrf
            <button name="action" value="pause">Pause</button>
            <button name="action" value="resume">Resume</button>
            <button name="action" value="cancel">Cancel</button>
            <button name="action" value="retry">Retry eligible failed messages</button>
        </form>
        @foreach($campaignReport as $row)
            <p class="mai-hint">+{{ $row->phone }} · {{ $row->name }} · {{ $row->status }}{{ $row->error ? ' · '.$row->error : '' }}</p>
        @endforeach
        @if(in_array((string) $campaignItem->campaign_status, ['queued', 'sending'], true))
            <script>setTimeout(function () { window.location.reload(); }, 15000);</script>
        @endif
    @endif
</div>
