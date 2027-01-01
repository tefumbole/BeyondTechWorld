@extends(!empty($clientBook) ? 'whatsapp_hub.customer_shell' : 'layout.main')

@section('content')
@php $anTab = 'announcements.contacts'; @endphp
<section class="forms">
    <div class="container-fluid an-shell">
        @if(empty($clientBook))
            @include('announcement_manager.partials.tabs')
        @endif
        <div class="mb-4">
            <h1 class="an-title"><i class="dripicons-user-group"></i> Contacts Rearrange</h1>
            <p class="an-subtitle">Names use the Campay record first, then the name saved on the phone, then the WhatsApp name. A name you edit here stays on this account.</p>
        </div>
        @if(session('message'))
            <div class="alert alert-success">{{ session('message') }}</div>
        @endif
        @if(session('not_permitted'))
            <div class="alert alert-danger">{{ session('not_permitted') }}</div>
        @endif
        <form method="GET" class="form-inline mb-3">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-2" placeholder="Search name or number">
            <button class="an-btn-primary mb-2" type="submit">Search</button>
        </form>
        <div class="an-page-card">
            <p class="text-muted small">{{ number_format($directory['total']) }} contacts on this account. Campay names come from records already resolved. No new lookups are started from this page.</p>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Number</th>
                            <th>Campay</th>
                            <th>Saved</th>
                            <th>WhatsApp</th>
                            <th>Source</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($directory['rows'] as $row)
                            <tr>
                                <td>
                                    <form method="POST" action="{{ !empty($clientBook) ? route('whatsapp.mai.announcements.contacts.save') : route('announcements.contacts.save') }}" class="d-flex" style="gap:6px;">
                                        @csrf
                                        <input type="hidden" name="phone" value="{{ $row['phone'] }}">
                                        <input type="text" name="name" value="{{ $row['name'] }}" class="form-control form-control-sm" maxlength="191">
                                        <button class="an-btn-outline" type="submit">Save</button>
                                    </form>
                                    @if(!empty($row['locked']))
                                        <span class="text-muted small">Edited name</span>
                                    @endif
                                </td>
                                <td>+{{ $row['phone'] }}</td>
                                <td>{{ $row['campay_name'] ?: '—' }}</td>
                                <td>{{ $row['saved_name'] ?: '—' }}</td>
                                <td>{{ $row['wa_name'] ?: '—' }}</td>
                                <td>{{ $row['source'] ?: '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ !empty($clientBook) ? route('whatsapp.mai.announcements.contacts.exclude') : route('announcements.contacts.exclude') }}">
                                        @csrf
                                        <input type="hidden" name="phone" value="{{ $row['phone'] }}">
                                        <input type="hidden" name="excluded" value="{{ !empty($row['excluded']) ? '0' : '1' }}">
                                        <button class="an-btn-outline" type="submit">{{ !empty($row['excluded']) ? 'Include' : 'Exclude' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No contacts on this account yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
@endsection
