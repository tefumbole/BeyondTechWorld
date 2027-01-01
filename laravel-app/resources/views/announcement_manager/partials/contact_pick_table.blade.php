@php $editable = !empty($editable); @endphp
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
                @if($editable)<th></th>@endif
            </tr>
        </thead>
        <tbody id="an-contact-rows">
            @forelse($directory['rows'] as $row)
                <tr>
                    <td><input type="checkbox" name="phones[]" value="{{ $row['phone'] }}" class="an-contact-pick"></td>
                    <td>
                        @if($editable)
                            <input type="text" name="names[{{ $row['phone'] }}]" value="{{ $row['name'] }}" class="form-control form-control-sm" maxlength="191">
                            @if(!empty($row['locked']))
                                <span class="text-muted small">Edited name</span>
                            @endif
                        @else
                            {{ $row['name'] }}
                        @endif
                    </td>
                    <td>+{{ $row['phone'] }}</td>
                    <td>{{ $row['campay_name'] ?: '—' }}</td>
                    <td>{{ $row['saved_name'] ?: '—' }}</td>
                    <td>{{ $row['wa_name'] ?: '—' }}</td>
                    @if($editable)
                        <td>
                            <button class="an-btn-outline an-contact-delete" type="button" data-phone="{{ $row['phone'] }}">Delete</button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $editable ? 7 : 6 }}" class="text-center text-muted py-4">No WhatsApp contacts in this view.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
