@php
    $contactView = $contactView ?? 'named';
    $contactSendLists = $contactSendLists ?? [];
    $contactSendListId = (int) ($contactSendListId ?? 0);
    $contactSendListMembers = $contactSendListMembers ?? [];
    $rows = isset($contactDirectory['rows']) ? $contactDirectory['rows'] : [];
    $tabs = [
        'named' => 'Contacts with names',
        'group' => 'WhatsApp Group',
        'unnamed' => 'Contacts without names',
        'lists' => 'Create a send list',
    ];
@endphp
<div class="mai-choice">
    <p class="mai-hint">WhatsApp contacts only. Campay name first. If Campay has no name, the saved name or the WhatsApp name is shown.</p>
    <div class="mai-contact-tabs">
        @foreach($tabs as $key => $label)
            <a href="{{ route($hubRoute, ['pane' => 'contacts', 'view' => $key]) }}" class="{{ $contactView === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
    @if($contactView === 'group')
        <form method="GET" action="{{ route($hubRoute) }}">
            <input type="hidden" name="pane" value="contacts">
            <input type="hidden" name="view" value="group">
            @include('announcement_manager.partials.contact_group_picker', ['pickerName' => 'contact_group', 'pickerGroups' => ($contactGroups ?? []), 'pickerValue' => request('contact_group')])
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or number" autocomplete="off" data-contact-live-search>
            <button type="submit">Show</button>
        </form>
        @if(request('contact_group'))
            <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.resolve') }}">
                @csrf
                <input type="hidden" name="group" value="{{ request('contact_group') }}">
                <button type="submit">Resolve this group with Campay</button>
            </form>
        @endif
    @elseif($contactView !== 'lists')
        <form method="GET" action="{{ route($hubRoute) }}">
            <input type="hidden" name="pane" value="contacts">
            <input type="hidden" name="view" value="{{ $contactView }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or number" autocomplete="off" data-contact-live-search>
            <button type="submit">Show</button>
        </form>
    @endif

    @if($contactView === 'lists')
        <p class="mai-hint">Choose a WhatsApp group or all WhatsApp contacts, select the people you want, then create the send list. Contacts with names appear first.</p>
        <form method="GET" action="{{ route($hubRoute) }}">
            <input type="hidden" name="pane" value="contacts">
            <input type="hidden" name="view" value="lists">
            @if($contactSendListId)
                <input type="hidden" name="list" value="{{ $contactSendListId }}">
            @endif
            @include('announcement_manager.partials.contact_group_picker', ['pickerName' => 'contact_group', 'pickerGroups' => ($contactGroups ?? []), 'pickerValue' => request('contact_group'), 'pickerAllowAll' => true])
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or number" autocomplete="off" data-contact-live-search>
            <button type="submit">Show</button>
        </form>
        <p class="mai-hint" id="mai-contact-count">{{ number_format(isset($contactDirectory['total']) ? $contactDirectory['total'] : count($rows)) }} WhatsApp contacts. Contacts with names are listed first.</p>
        @if($contactSendLists)
            <div class="an-search-select" data-search-select>
                <button type="button" class="an-search-select-btn" data-search-toggle>Choose a send list</button>
                <div class="an-search-select-menu" data-search-menu hidden>
                    <input type="search" data-search-filter placeholder="Search a send list" autocomplete="off">
                    <div class="an-search-select-options">
                        @foreach($contactSendLists as $list)
                            <a class="an-search-select-option{{ $contactSendListId === (int) $list['id'] ? ' is-active' : '' }}" href="{{ route($hubRoute, ['pane' => 'contacts', 'view' => 'lists', 'list' => $list['id']]) }}" data-name="{{ $list['name'] }}">{{ $list['name'] }} · {{ $list['members'] }} contacts</a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
        @if($contactSendListId)
            @foreach($contactSendListMembers as $member)
                <p class="mai-hint">{{ $member['name'] }} · +{{ $member['phone'] }}</p>
            @endforeach
            <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.lists.delete') }}" onsubmit="return confirm('Remove this send list?');">
                @csrf
                <input type="hidden" name="list" value="{{ $contactSendListId }}">
                <button type="submit">Delete this send list</button>
            </form>
        @endif
        <form method="POST" action="{{ $contactSendListId ? route('whatsapp.mai.announcements.contacts.lists.add') : route('whatsapp.mai.announcements.contacts.lists') }}">
            @csrf
            <input type="hidden" name="group" value="{{ request('contact_group') }}">
            @if($contactSendListId)
                <input type="hidden" name="list" value="{{ $contactSendListId }}">
            @else
                <input type="text" name="name" maxlength="191" placeholder="Name this send list" required autocomplete="off">
            @endif
            <button type="submit">{{ $contactSendListId ? 'Add selected to send list' : 'Create send list with selected contacts' }}</button>
            @if(request('contact_group'))
                <button type="submit" name="from_group" value="1">{{ $contactSendListId ? 'Add this WhatsApp group' : 'Create send list from this WhatsApp group' }}</button>
            @endif
            <label><input type="checkbox" id="mai-contact-all"> Select all</label>
            <div id="mai-contact-rows">
            @forelse($rows as $row)
                <div class="letter-card" style="margin-top:10px;">
                    <label><input type="checkbox" name="phones[]" value="{{ $row['phone'] }}" class="mai-contact-pick"> {{ $row['name'] }} · +{{ $row['phone'] }}</label>
                </div>
            @empty
                <p class="mai-hint">No WhatsApp contacts in this view.</p>
            @endforelse
            </div>
        </form>
    @elseif($contactView === 'group' && ! request('contact_group'))
        <p class="mai-hint">Search and choose a WhatsApp group, then edit and save the contacts in that group.</p>
    @else
        <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.save_all') }}">
            @csrf
            <input type="hidden" name="group" value="{{ request('contact_group') }}">
            <label><input type="checkbox" id="mai-contact-all"> Select all</label>
            <button type="submit">Save all</button>
            <button type="submit" formaction="{{ route('whatsapp.mai.announcements.contacts.delete') }}" onclick="return confirm('Delete the selected contacts from this list?');">Delete selected</button>
            <div id="mai-contact-rows">
            @forelse($rows as $row)
                <div class="letter-card" style="margin-top:10px;">
                    <label><input type="checkbox" name="phones[]" value="{{ $row['phone'] }}" class="mai-contact-pick"> +{{ $row['phone'] }}</label>
                    <p class="mai-hint">Campay: {{ $row['campay_name'] ?: '—' }} · Saved: {{ $row['saved_name'] ?: '—' }} · WhatsApp: {{ $row['wa_name'] ?: '—' }}</p>
                    <input type="text" name="names[{{ $row['phone'] }}]" value="{{ $row['name'] }}" maxlength="191">
                    <button class="an-contact-delete" type="button" data-phone="{{ $row['phone'] }}">Delete</button>
                </div>
            @empty
                <p class="mai-hint">No WhatsApp contacts in this view.</p>
            @endforelse
            </div>
        </form>
        <form method="POST" action="{{ route('whatsapp.mai.announcements.contacts.delete') }}" id="mai-contact-one-delete">
            @csrf
            <input type="hidden" name="group" value="{{ request('contact_group') }}">
            <input type="hidden" name="phones[]" id="mai-contact-one-phone" value="">
        </form>
    @endif
</div>
<style>
.mai-contact-tabs { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 12px; }
.mai-contact-tabs a { padding:8px 12px; border-radius:999px; border:1px solid #cbd5e1; text-decoration:none; color:#334155; font-weight:700; }
.mai-contact-tabs a.is-active { background:#0b3f90; border-color:#0b3f90; color:#fff; }
.an-search-select { position:relative; margin:8px 0; }
.an-search-select-btn, .an-search-select-option { width:100%; text-align:left; }
.an-search-select-menu { position:absolute; z-index:20; left:0; right:0; background:#fff; border:1px solid #d1d5db; border-radius:10px; padding:8px; }
.an-search-select-options { max-height:240px; overflow:auto; }
.an-search-select-option { display:block; padding:8px; color:#1f2937; text-decoration:none; border:0; background:#fff; }
</style>
@include('announcement_manager.partials.contact_rearrange_script', [
    'contactSearchUrl' => route('whatsapp.mai.announcements.contacts.search'),
    'contactSearchView' => $contactView,
    'contactSearchGroup' => request('contact_group'),
    'contactSearchEditable' => $contactView !== 'lists',
    'contactSearchHub' => true,
])
