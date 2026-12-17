{{-- Wilayah: Kecamatan <-> Dapil otomatis dua arah (data dari master wilayah).
     Variabel: $districts, $dapils (opsional), $pre (opsional district_id), $preDapil (opsional dapil_id) --}}
@php
    $selectedDistrictId = old('district_id', $pre ?? null);
    $selectedDistrictObj = $selectedDistrictId
        ? $districts->firstWhere('id', (int) $selectedDistrictId)
        : null;
    $selectedDapilId = old('dapil_id', $preDapil ?? ($selectedDistrictObj?->dapil_id ?? null));
    $hasDapilSelect = isset($dapils);
@endphp

<div class="grid sm:grid-cols-2 gap-4" data-region-pair>
    <div>
        <label class="fm-label">Kabupaten</label>
        <input class="fm-input bg-slate-50" value="Kabupaten Sukabumi" readonly>
    </div>

    @if ($hasDapilSelect)
        <div>
            <label class="fm-label">Dapil</label>
            <select class="fm-input" name="dapil_id" data-role="dapil-select">
                <option value="">— Semua / Otomatis dari Kecamatan —</option>
                @foreach ($dapils as $dp)
                    <option value="{{ $dp->id }}" data-dapil-name="{{ $dp->name }}" @selected((string) $selectedDapilId === (string) $dp->id)>
                        {{ $dp->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="fm-label">Kecamatan *</label>
            <select class="fm-input" name="district_id" data-role="district-select" required>
                <option value="">— Pilih kecamatan —</option>
                @foreach ($districts as $d)
                    <option
                        value="{{ $d->id }}"
                        data-dapil-id="{{ $d->dapil_id }}"
                        data-dapil-name="{{ $d->dapil?->name }}"
                        @selected((string) $selectedDistrictId === (string) $d->id)
                    >{{ $d->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="fm-label">Dapil Terpilih (otomatis)</label>
            <input class="fm-input bg-slate-50 font-bold" data-role="dapil-output" readonly placeholder="Terisi otomatis">
        </div>
    @else
        <div>
            <label class="fm-label">Kecamatan *</label>
            <select class="fm-input" name="district_id" data-role="district-select" required>
                <option value="">— Pilih kecamatan —</option>
                @foreach ($districts as $d)
                    <option
                        value="{{ $d->id }}"
                        data-dapil-id="{{ $d->dapil_id }}"
                        data-dapil-name="{{ $d->dapil?->name }}"
                        @selected((string) $selectedDistrictId === (string) $d->id)
                    >{{ $d->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="sm:col-span-2">
            <label class="fm-label">Dapil (otomatis)</label>
            <input class="fm-input bg-slate-50 font-bold" data-role="dapil-output" readonly placeholder="Terisi otomatis setelah memilih kecamatan">
        </div>
    @endif
</div>

<script>
(function () {
    const containers = document.querySelectorAll('[data-region-pair]');
    containers.forEach((box) => {
        if (box.dataset.regionBound === '1') return;
        box.dataset.regionBound = '1';

        const dapilSel = box.querySelector('[data-role="dapil-select"]');
        const distSel = box.querySelector('[data-role="district-select"]');
        const dapilOut = box.querySelector('[data-role="dapil-output"]');
        if (!distSel) return;

        const allDistrictOptions = Array.from(distSel.options)
            .slice(1)
            .map((opt) => ({
                value: opt.value,
                text: opt.text,
                dapilId: opt.dataset.dapilId || '',
                dapilName: opt.dataset.dapilName || '',
            }));

        const rebuildDistrictOptions = (filterDapilId, preferredDistrictValue) => {
            const placeholder = distSel.options[0];
            distSel.innerHTML = '';
            if (placeholder) distSel.appendChild(placeholder);

            const list = filterDapilId
                ? allDistrictOptions.filter((item) => item.dapilId === String(filterDapilId))
                : allDistrictOptions;

            list.forEach((item) => {
                const opt = document.createElement('option');
                opt.value = item.value;
                opt.text = item.text;
                opt.dataset.dapilId = item.dapilId;
                opt.dataset.dapilName = item.dapilName;
                if (preferredDistrictValue && String(preferredDistrictValue) === String(item.value)) {
                    opt.selected = true;
                }
                distSel.appendChild(opt);
            });

            if (!list.some((item) => item.value === distSel.value)) {
                distSel.value = '';
            }
        };

        const syncOutput = () => {
            const selectedDist = distSel.options[distSel.selectedIndex];
            if (selectedDist && selectedDist.value) {
                if (dapilSel && selectedDist.dataset.dapilId) {
                    dapilSel.value = selectedDist.dataset.dapilId;
                }
                if (dapilOut) {
                    dapilOut.value = selectedDist.dataset.dapilName || '';
                }
            } else if (dapilSel && dapilSel.value) {
                const selectedDapil = dapilSel.options[dapilSel.selectedIndex];
                if (dapilOut) {
                    dapilOut.value = selectedDapil ? (selectedDapil.dataset.dapilName || '') : '';
                }
            } else if (dapilOut) {
                dapilOut.value = '';
            }
        };

        if (dapilSel) {
            dapilSel.addEventListener('change', () => {
                rebuildDistrictOptions(dapilSel.value, distSel.value);
                syncOutput();
            });
        }

        distSel.addEventListener('change', () => {
            const selectedDist = distSel.options[distSel.selectedIndex];
            if (dapilSel && selectedDist && selectedDist.dataset.dapilId) {
                if (dapilSel.value !== selectedDist.dataset.dapilId) {
                    dapilSel.value = selectedDist.dataset.dapilId;
                    rebuildDistrictOptions(dapilSel.value, selectedDist.value);
                    distSel.value = selectedDist.value;
                }
            }
            syncOutput();
        });

        if (dapilSel && dapilSel.value) {
            rebuildDistrictOptions(dapilSel.value, distSel.value);
        }
        syncOutput();
    });
})();
</script>