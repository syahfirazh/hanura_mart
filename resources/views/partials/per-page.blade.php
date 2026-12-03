@php
    $currentPerPage = in_array((int) request('per_page'), [10, 20, 50, 100], true)
        ? (int) request('per_page')
        : 10;
@endphp
<form method="GET" class="inline-flex items-center gap-2 text-xs text-slate-600">
    @foreach (request()->except(['per_page', 'page']) as $k => $v)
        @if (is_scalar($v) && $v !== null && $v !== '')
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endif
    @endforeach
    <label for="per_page_{{ $id ?? 'tbl' }}" class="font-semibold">Tampilkan</label>
    <select id="per_page_{{ $id ?? 'tbl' }}" name="per_page" onchange="this.form.submit()" class="fm-input !py-1.5 !px-3 !w-auto text-xs font-num font-bold">
        @foreach ([10, 20, 50, 100] as $opt)
            <option value="{{ $opt }}" @selected($currentPerPage === $opt)>{{ $opt }}</option>
        @endforeach
    </select>
    <span>baris</span>
</form>