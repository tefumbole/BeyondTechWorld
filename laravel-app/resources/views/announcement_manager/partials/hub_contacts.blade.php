<div class="mai-choice">
    <p class="mai-hint">Campay name first, then the name saved on this phone, then the WhatsApp name. A name you save here stays on this account.</p>
    <form method="GET" action="{{ route($hubRoute) }}">
        <input type="hidden" name="pane" value="contacts">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or number">
        <button type="submit">Search</button>
    </form>
    @php $rows = isset($contactDirectory['rows']) ? $contactDirectory['rows'] : []; @endphp
    @forelse($rows as $row)
        <div class="letter-card" style="margin-top:10px;">
            <p><strong>{{ $row['name'] }}</strong><br>+{{ $row['phone'] }}</p>
            <p class="mai-hint">Campay: {{ $row['campay_name'] ?: '—' }} · Saved: {{ $row['saved_name'] ?: '—' }} · WhatsApp: {{ $row['wa_name'] ?: '—' }}</p>
            <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.save') }}">
                @csrf
                <input type="hidden" name="phone" value="{{ $row['phone'] }}">
                <input type="text" name="name" value="{{ $row['name'] }}" maxlength="191">
                <button type="submit">Save name</button>
            </form>
            <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.exclude') }}">
                @csrf
                <input type="hidden" name="phone" value="{{ $row['phone'] }}">
                <input type="hidden" name="excluded" value="{{ !empty($row['excluded']) ? '0' : '1' }}">
                <button type="submit">{{ !empty($row['excluded']) ? 'Include in campaigns' : 'Exclude from campaigns' }}</button>
            </form>
        </div>
    @empty
        <p class="mai-hint">No contacts on this account yet.</p>
    @endforelse
</div>
