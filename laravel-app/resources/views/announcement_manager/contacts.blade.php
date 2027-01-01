@extends(!empty($clientBook) ? 'whatsapp_hub.customer_shell' : 'layout.main')

@section('content')
@php
    $anTab = 'announcements.contacts';
    $groups = isset($groups) ? $groups : [];
    $group = isset($group) ? $group : '';
    $view = isset($view) ? $view : 'named';
    $sendLists = isset($sendLists) ? $sendLists : [];
    $sendListId = isset($sendListId) ? (int) $sendListId : 0;
    $sendListMembers = isset($sendListMembers) ? $sendListMembers : [];
    $tabs = [
        'named' => 'Contacts with names',
        'group' => 'WhatsApp Group',
        'unnamed' => 'Contacts without names',
        'lists' => 'Create a send list',
    ];
@endphp
<section class="forms">
    <div class="container-fluid an-shell">
        @if(empty($clientBook))
            @include('announcement_manager.partials.tabs', ['anContactTabs' => $tabs, 'anContactView' => $view])
        @else
            <nav class="an-subtabs" aria-label="Contacts Rearrange views">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('announcements.contacts', ['view' => $key]) }}" class="{{ $view === $key ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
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
        @if($view === 'group')
            <form method="GET" class="an-group-filter mb-3">
                <input type="hidden" name="view" value="group">
                @include('announcement_manager.partials.contact_group_picker', ['pickerName' => 'group', 'pickerGroups' => $groups, 'pickerValue' => $group])
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name or number" autocomplete="off" data-contact-live-search>
                <button class="an-btn-primary" type="submit">Show</button>
            </form>
            @if($group !== '')
                <form method="POST" action="{{ route('announcements.contacts.resolve') }}" class="mb-3">
                    @csrf
                    <input type="hidden" name="group" value="{{ $group }}">
                    <button class="an-btn-outline" type="submit">Resolve this group with Campay</button>
                    <span class="text-muted small">Uses names already resolved first. New Campay lookups stay within the daily limit. You can still edit any name.</span>
                </form>
            @endif
        @elseif($view !== 'lists')
            <form method="GET" class="form-inline mb-3">
                <input type="hidden" name="view" value="{{ $view }}">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-2" placeholder="Search name or number" autocomplete="off" data-contact-live-search>
                <button class="an-btn-primary mb-2" type="submit">Show</button>
            </form>
        @endif

        @if($view === 'lists')
            <div class="an-page-card">
                <p class="text-muted">Choose a WhatsApp group or all WhatsApp contacts, select the people you want, then create the send list. Contacts with names appear first.</p>
                @if($sendLists)
                    <div class="an-search-select mb-3" data-search-select>
                        @php
                            $sendListLabel = 'Choose a send list';
                            foreach ($sendLists as $list) {
                                if ($sendListId === (int) $list['id']) {
                                    $sendListLabel = $list['name'];
                                }
                            }
                        @endphp
                        <button type="button" class="an-search-select-btn" data-search-toggle>{{ $sendListLabel }}</button>
                        <div class="an-search-select-menu" data-search-menu hidden>
                            <input type="search" class="form-control" data-search-filter placeholder="Search a send list" autocomplete="off">
                            <div class="an-search-select-options">
                                @foreach($sendLists as $list)
                                    <a class="an-search-select-option{{ $sendListId === (int) $list['id'] ? ' is-active' : '' }}" href="{{ route('announcements.contacts', ['view' => 'lists', 'list' => $list['id']]) }}" data-name="{{ $list['name'] }}">{{ $list['name'] }} · {{ $list['members'] }} contacts</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                @if($sendListId)
                    <form method="POST" action="{{ route('announcements.contacts.lists.delete') }}" class="mb-3" onsubmit="return confirm('Remove this send list?');">
                        @csrf
                        <input type="hidden" name="list" value="{{ $sendListId }}">
                        <button class="an-btn-outline" type="submit">Delete this send list</button>
                    </form>
                    <h2 class="h5">Contacts in this send list</h2>
                    @forelse($sendListMembers as $member)
                        <form method="POST" action="{{ route('announcements.contacts.lists.remove') }}" class="d-flex justify-content-between align-items-center mb-2">
                            @csrf
                            <input type="hidden" name="list" value="{{ $sendListId }}">
                            <input type="hidden" name="phones[]" value="{{ $member['phone'] }}">
                            <span>{{ $member['name'] }} · +{{ $member['phone'] }}</span>
                            <button class="an-btn-outline" type="submit">Remove</button>
                        </form>
                    @empty
                        <p class="text-muted">No contacts in this send list yet.</p>
                    @endforelse
                @endif
            </div>
            <div class="an-page-card">
                <form method="GET" class="an-group-filter mb-3">
                    <input type="hidden" name="view" value="lists">
                    @if($sendListId)
                        <input type="hidden" name="list" value="{{ $sendListId }}">
                    @endif
                    @include('announcement_manager.partials.contact_group_picker', ['pickerName' => 'group', 'pickerGroups' => $groups, 'pickerValue' => $group, 'pickerAllowAll' => true])
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name or number" autocomplete="off" data-contact-live-search>
                    <button class="an-btn-primary" type="submit">Show</button>
                </form>
                <p class="text-muted small" id="an-contact-count">{{ number_format($directory['total']) }} WhatsApp contacts{{ $group !== '' ? ' in this group' : '' }}. Contacts with names are listed first.</p>
                <form method="POST" action="{{ $sendListId ? route('announcements.contacts.lists.add') : route('announcements.contacts.lists') }}">
                    @csrf
                    <input type="hidden" name="group" value="{{ $group }}">
                    @if($sendListId)
                        <input type="hidden" name="list" value="{{ $sendListId }}">
                    @else
                        <input type="text" name="name" class="form-control mb-2" maxlength="191" placeholder="Name this send list" required autocomplete="off">
                    @endif
                    <div class="d-flex flex-wrap mb-3" style="gap:8px;">
                        <button class="an-btn-primary" type="submit">{{ $sendListId ? 'Add selected to send list' : 'Create send list with selected contacts' }}</button>
                        @if($group !== '')
                            <button class="an-btn-outline" type="submit" name="from_group" value="1">{{ $sendListId ? 'Add this WhatsApp group' : 'Create send list from this WhatsApp group' }}</button>
                        @endif
                    </div>
                    @include('announcement_manager.partials.contact_pick_table', ['directory' => $directory, 'editable' => false])
                </form>
                @include('announcement_manager.partials.contact_pages', ['directory' => $directory])
            </div>
        @elseif($view === 'group' && $group === '')
            <div class="an-page-card">
                <p class="text-muted mb-0">Search and choose a WhatsApp group, then edit and save the contacts in that group.</p>
            </div>
        @else
            <div class="an-page-card">
                <p class="text-muted small" id="an-contact-count">{{ number_format($directory['total']) }} WhatsApp contacts{{ $view === 'group' ? ' in this group' : ($view === 'unnamed' ? ' without names' : ' with names') }}.</p>
                <form method="POST" action="{{ route('announcements.contacts.save_all') }}" id="an-contacts-form">
                    @csrf
                    <input type="hidden" name="group" value="{{ $group }}">
                    <input type="hidden" name="view" value="{{ $view }}">
                    <div class="d-flex flex-wrap mb-3" style="gap:8px;">
                        <button class="an-btn-primary" type="submit">Save all</button>
                        <button class="an-btn-outline" type="submit" formaction="{{ route('announcements.contacts.delete') }}" onclick="return confirm('Delete the selected contacts from this list?');">Delete selected</button>
                    </div>
                    @include('announcement_manager.partials.contact_pick_table', ['directory' => $directory, 'editable' => true])
                </form>
                <form method="POST" action="{{ route('announcements.contacts.delete') }}" id="an-contact-one-delete">
                    @csrf
                    <input type="hidden" name="group" value="{{ $group }}">
                    <input type="hidden" name="phones[]" id="an-contact-one-phone" value="">
                </form>
                @include('announcement_manager.partials.contact_pages', ['directory' => $directory])
            </div>
        @endif
    </div>
</section>
@include('announcement_manager.partials.contact_rearrange_script', [
    'contactSearchUrl' => isset($contactSearchUrl) ? $contactSearchUrl : route('announcements.contacts.search'),
    'contactSearchView' => $view,
    'contactSearchGroup' => $group,
    'contactSearchEditable' => $view !== 'lists',
])
@endsection
