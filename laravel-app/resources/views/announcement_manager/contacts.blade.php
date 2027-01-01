@extends(!empty($clientBook) ? 'whatsapp_hub.customer_shell' : 'layout.main')

@section('content')
@php
    $anTab = 'announcements.contacts';
    $groups = isset($groups) ? $groups : [];
    $group = isset($group) ? $group : '';
@endphp
<section class="forms">
    <div class="container-fluid an-shell">
        @if(empty($clientBook))
            @include('announcement_manager.partials.tabs')
        @endif
        <div class="mb-4">
            <h1 class="an-title"><i class="dripicons-user-group"></i> Contacts Rearrange</h1>
            <p class="an-subtitle">WhatsApp contacts only. Campay name first. If Campay has no name, the saved WhatsApp name or the WhatsApp profile name is shown. Edit as many names as you need, then save them together.</p>
        </div>
        @if(session('message'))
            <div class="alert alert-success">{{ session('message') }}</div>
        @endif
        @if(session('not_permitted'))
            <div class="alert alert-danger">{{ session('not_permitted') }}</div>
        @endif
        <form method="GET" class="form-inline mb-3">
            <select name="group" class="form-control mr-2 mb-2" style="min-width:240px;">
                <option value="">All WhatsApp contacts</option>
                @foreach($groups as $one)
                    <option value="{{ $one['jid'] ?? '' }}" {{ $group === ($one['jid'] ?? '') ? 'selected' : '' }}>{{ !empty($one['name']) ? $one['name'] : 'WhatsApp group' }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-2" placeholder="Search name or number">
            <button class="an-btn-primary mb-2" type="submit">Show</button>
        </form>
        @if($group !== '')
            <form method="POST" action="{{ route('announcements.contacts.resolve') }}" class="mb-3">
                @csrf
                <input type="hidden" name="group" value="{{ $group }}">
                <button class="an-btn-outline" type="submit">Resolve this group with Campay</button>
                <span class="text-muted small">Uses names already resolved first. New Campay lookups stay within the daily limit. You can still edit any name.</span>
            </form>
        @endif
        <div class="an-page-card">
            <p class="text-muted small">{{ number_format($directory['total']) }} WhatsApp contacts{{ $group !== '' ? ' in this group' : '' }}.</p>
            <form method="POST" action="{{ route('announcements.contacts.save_all') }}" id="an-contacts-form">
                @csrf
                <input type="hidden" name="group" value="{{ $group }}">
                <div class="d-flex flex-wrap mb-3" style="gap:8px;">
                    <button class="an-btn-primary" type="submit">Save all</button>
                    <button class="an-btn-outline" type="submit" formaction="{{ route('announcements.contacts.delete') }}" onclick="return confirm('Delete the selected contacts from this list?');">Delete selected</button>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="an-contact-all"></th>
                                <th>Name</th>
                                <th>Number</th>
                                <th>Campay</th>
                                <th>Saved</th>
                                <th>WhatsApp</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($directory['rows'] as $row)
                                <tr>
                                    <td><input type="checkbox" name="phones[]" value="{{ $row['phone'] }}" class="an-contact-pick"></td>
                                    <td>
                                        <input type="text" name="names[{{ $row['phone'] }}]" value="{{ $row['name'] }}" class="form-control form-control-sm" maxlength="191">
                                        @if(!empty($row['locked']))
                                            <span class="text-muted small">Edited name</span>
                                        @endif
                                    </td>
                                    <td>+{{ $row['phone'] }}</td>
                                    <td>{{ $row['campay_name'] ?: '—' }}</td>
                                    <td>{{ $row['saved_name'] ?: '—' }}</td>
                                    <td>{{ $row['wa_name'] ?: '—' }}</td>
                                    <td>
                                        <button class="an-btn-outline an-contact-delete" type="button" data-phone="{{ $row['phone'] }}">Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No WhatsApp contacts in this view.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
            <form method="POST" action="{{ route('announcements.contacts.delete') }}" id="an-contact-one-delete">
                @csrf
                <input type="hidden" name="group" value="{{ $group }}">
                <input type="hidden" name="phones[]" id="an-contact-one-phone" value="">
            </form>
            @if($directory['pages'] > 1)
                <div class="mt-3">
                    @for($p = 1; $p <= $directory['pages']; $p++)
                        <a href="{{ request()->fullUrlWithQuery(['page' => $p]) }}" class="{{ $p === $directory['page'] ? 'font-weight-bold' : '' }}">{{ $p }}</a>
                    @endfor
                </div>
            @endif
        </div>
    </div>
</section>
<script>
document.getElementById('an-contact-all') && document.getElementById('an-contact-all').addEventListener('change', function () {
    document.querySelectorAll('.an-contact-pick').forEach(function (box) { box.checked = this.checked; }.bind(this));
});
document.querySelectorAll('.an-contact-delete').forEach(function (button) {
    button.addEventListener('click', function () {
        if (!confirm('Delete this contact from this list?')) {
            return;
        }
        document.getElementById('an-contact-one-phone').value = button.getAttribute('data-phone');
        document.getElementById('an-contact-one-delete').submit();
    });
});
</script>
@endsection
