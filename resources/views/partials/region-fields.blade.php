{{-- Kecamatan -> Dapil otomatis (data dari master wilayah). Variabel: $districts, $pre (opsional) --}}
<div class="grid sm:grid-cols-2 gap-4">
    <div><label class="fm-label">Kabupaten</label><input class="fm-input bg-slate-50" value="Kabupaten Sukabumi" readonly></div>
    <div><label class="fm-label">Kecamatan *</label>
        <select class="fm-input" name="district_id" id="districtSel" required>
            <option value="">— Pilih kecamatan —</option>
            @foreach ($districts as $d)<option value="{{ $d->id }}" data-dapil="{{ $d->dapil?->name }}" @selected(old('district_id', $pre ?? null) == $d->id)>{{ $d->name }}</option>@endforeach
        </select></div>
    <div class="sm:col-span-2"><label class="fm-label">Dapil (otomatis)</label><input class="fm-input bg-slate-50 font-bold" id="dapilOut" readonly placeholder="Terisi otomatis setelah memilih kecamatan"></div>
</div>
<script>
(function(){const s=document.getElementById('districtSel'),o=document.getElementById('dapilOut');
const f=()=>{const op=s.options[s.selectedIndex];o.value=op&&op.dataset.dapil?op.dataset.dapil:'';};s.addEventListener('change',f);f();})();
</script>
