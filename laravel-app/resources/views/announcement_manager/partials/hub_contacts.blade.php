<div class="mai-choice">
    <p class="mai-hint">WhatsApp contacts only. Campay name first. If Campay has no name, the saved name or the WhatsApp name is shown. Edit several names, then save them together.</p>
    <form method="GET" action="{{ route($hubRoute) }}">
        <input type="hidden" name="pane" value="contacts">
        <select name="contact_group">
            <option value="">All WhatsApp contacts</option>
            @foreach(($contactGroups ?? []) as $one)
                <option value="{{ $one['jid'] ?? '' }}" {{ request('contact_group') === ($one['jid'] ?? '') ? 'selected' : '' }}>{{ !empty($one['name']) ? $one['name'] : 'WhatsApp group' }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or number">
        <button type="submit">Show</button>
    </form>
    @if(request('contact_group'))
        <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.resolve') }}">
            @csrf
            <input type="hidden" name="group" value="{{ request('contact_group') }}">
            <button type="submit">Resolve this group with Campay</button>
        </form>
    @endif
    @php $rows = isset($contactDirectory['rows']) ? $contactDirectory['rows'] : []; @endphp
    <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.save_all') }}">
        @csrf
        <input type="hidden" name="group" value="{{ request('contact_group') }}">
        <label><input type="checkbox" id="mai-contact-all"> Select all</label>
        <button type="submit">Save all</button>
        <button type="submit" formaction="{{ route('whatsapp.mai.announcements.contacts.delete') }}" onclick="return confirm('Delete the selected contacts from this list?');">Delete selected</button>
        @forelse($rows as $row)
            <div class="letter-card" style="margin-top:10px;">
                <label><input type="checkbox" name="phones[]" value="{{ $row['phone'] }}" class="mai-contact-pick"> +{{ $row['phone'] }}</label>
                <p class="mai-hint">Campay: {{ $row['campay_name'] ?: '—' }} · Saved: {{ $row['saved_name'] ?: '—' }} · WhatsApp: {{ $row['wa_name'] ?: '—' }}</p>
                <input type="text" name="names[{{ $row['phone'] }}]" value="{{ $row['name'] }}" maxlength="191">
            </div>
        @empty
            <p class="mai-hint">No WhatsApp contacts in this view.</p>
        @endforelse
    </form>
</div>
<script>
document.getElementById('mai-contact-all') && document.getElementById('mai-contact-all').addEventListener('change', function () {
    document.querySelectorAll('.mai-contact-pick').forEach(function (box) { box.checked = this.checked; }.bind(this));
});
</script>
