@php
    $pickerName = $pickerName ?? 'group';
    $pickerGroups = $pickerGroups ?? [];
    $pickerValue = $pickerValue ?? '';
    $pickerAllowAll = !empty($pickerAllowAll);
    $pickerLabel = $pickerAllowAll ? 'All WhatsApp contacts' : 'Choose a WhatsApp group';
    foreach ($pickerGroups as $one) {
        if (($one['jid'] ?? '') === $pickerValue) {
            $pickerLabel = !empty($one['name']) ? $one['name'] : 'WhatsApp group';
            if (isset($one['members']) && $one['members'] !== null) {
                $pickerLabel .= ' · '.number_format((int) $one['members']);
            }
            break;
        }
    }
@endphp
<div class="an-search-select" data-search-select>
    <input type="hidden" name="{{ $pickerName }}" value="{{ $pickerValue }}" data-search-value>
    <button type="button" class="an-search-select-btn" data-search-toggle>{{ $pickerLabel }}</button>
    <div class="an-search-select-menu" data-search-menu hidden>
        <input type="search" class="form-control" data-search-filter placeholder="Search a group" autocomplete="off">
        <div class="an-search-select-options" data-search-options>
            @if($pickerAllowAll)
                <button type="button" class="an-search-select-option{{ $pickerValue === '' ? ' is-active' : '' }}" data-jid="" data-name="All WhatsApp contacts">All WhatsApp contacts</button>
            @endif
            @foreach($pickerGroups as $one)
                @php
                    $optionName = !empty($one['name']) ? $one['name'] : 'WhatsApp group';
                    if (isset($one['members']) && $one['members'] !== null) {
                        $optionName .= ' · '.number_format((int) $one['members']);
                    }
                @endphp
                <button type="button" class="an-search-select-option{{ $pickerValue === ($one['jid'] ?? '') ? ' is-active' : '' }}" data-jid="{{ $one['jid'] ?? '' }}" data-name="{{ $optionName }}">{{ $optionName }}</button>
            @endforeach
        </div>
    </div>
</div>
