@if (session('success') || session('error') || session('info'))
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('success')) HN.toast(@json(session('success')), 'success'); @endif
  @if (session('error')) HN.toast(@json(session('error')), 'error'); @endif
  @if (session('info')) HN.toast(@json(session('info')), 'info'); @endif
});
</script>
@endif
