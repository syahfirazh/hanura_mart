{{-- Lokasi Google Maps: tombol "Gunakan lokasi saya", tempel tautan, atau isi koordinat. Variabel: $m (model/null) --}}
<div class="rounded-2xl border border-lime bg-cream/60 p-4 space-y-3">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <p class="text-sm font-bold"><i class="fa-solid fa-map-location-dot text-hred mr-1"></i>Lokasi Google Maps</p>
        <button type="button" id="geoBtn" class="btn-press text-xs font-bold bg-forest text-white px-3.5 py-2 rounded-xl"><i class="fa-solid fa-crosshairs mr-1"></i>Gunakan lokasi saya</button>
    </div>
    <div><input class="fm-input" type="url" name="maps_url" id="mapsUrl" placeholder="Tempel tautan Google Maps (https://maps.google.com/…)" value="{{ old('maps_url', $m->maps_url ?? '') }}"></div>
    <div class="grid grid-cols-2 gap-3">
        <input class="fm-input font-num" name="latitude" id="latIn" placeholder="Latitude" value="{{ old('latitude', $m->latitude ?? '') }}">
        <input class="fm-input font-num" name="longitude" id="lngIn" placeholder="Longitude" value="{{ old('longitude', $m->longitude ?? '') }}"></div>
    <a id="mapsPreview" target="_blank" rel="noopener" class="hidden text-xs font-bold text-deep hover:underline"><i class="fa-solid fa-arrow-up-right-from-square mr-1"></i>Cek titik di Google Maps</a>
</div>
<script>
(function(){
  const lat=document.getElementById('latIn'),lng=document.getElementById('lngIn'),a=document.getElementById('mapsPreview');
  const show=()=>{if(lat.value&&lng.value){a.href='https://www.google.com/maps?q='+encodeURIComponent(lat.value+','+lng.value);a.classList.remove('hidden');}};
  document.getElementById('geoBtn').addEventListener('click',()=>{
    if(!navigator.geolocation){HN.toast('Peramban tidak mendukung geolokasi.','error');return;}
    navigator.geolocation.getCurrentPosition(p=>{lat.value=p.coords.latitude.toFixed(7);lng.value=p.coords.longitude.toFixed(7);show();HN.toast('Lokasi terisi.');},
      ()=>HN.toast('Izin lokasi ditolak. Tempel tautan Maps atau isi koordinat manual.','error'),{enableHighAccuracy:true,timeout:10000});});
  lat.addEventListener('input',show);lng.addEventListener('input',show);show();
})();
</script>
