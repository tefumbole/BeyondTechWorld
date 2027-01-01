@include('announcement_manager.partials.styles')
@php
    $anTab = $anTab ?? '';
    $tabs = [
        ['announcements.compose', 'Compose', 'dripicons-document-edit', 'tone-blue'],
        ['announcements.contacts', 'Contacts Rearrange', 'dripicons-user-group', 'tone-teal'],
        ['announcements.index', 'All Announcements', 'dripicons-document', 'tone-gold'],
        ['announcements.scheduled', 'Scheduled', 'dripicons-clock', 'tone-orange'],
        ['announcements.reminders', 'Reminders', 'dripicons-clock', 'tone-teal'],
        ['announcements.templates', 'Templates', 'dripicons-folder', 'tone-purple'],
        ['announcements.categories', 'Categories', 'dripicons-view-list', 'tone-green'],
    ];
@endphp
<nav class="an-nav" aria-label="Announcements">
    @foreach($tabs as $tab)
        <a href="{{ route($tab[0]) }}" class="{{ $tab[3] }} {{ $anTab === $tab[0] ? 'is-active' : '' }}">
            <i class="{{ $tab[2] }}"></i> {{ $tab[1] }}
        </a>
    @endforeach
</nav>
@if(!empty($anContactTabs) && is_array($anContactTabs))
<nav class="an-nav an-nav-sub" aria-label="Contacts Rearrange views">
    @foreach($anContactTabs as $key => $label)
        <a href="{{ route('announcements.contacts', ['view' => $key]) }}" class="tone-teal {{ ($anContactView ?? '') === $key ? 'is-active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>
@endif
