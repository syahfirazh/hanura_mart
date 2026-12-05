<div id="cartOverlay" data-close-cart style="z-index: 9998;" class="fixed inset-0 bg-forest/50 backdrop-blur-sm"></div>
<aside id="cartDrawer" style="z-index: 9999; height:100vh; height:100dvh; padding-top:env(safe-area-inset-top);" class="fixed top-0 right-0 w-full max-w-md bg-cream shadow-2xl flex flex-col overflow-hidden" aria-label="Keranjang belanja">
    <div class="relative z-20 flex-shrink-0 flex items-center justify-between gap-3 px-5 py-4 sm:px-6 sm:py-5 border-b border-forest/10 bg-white">
        <div class="min-w-0">
            <h2 class="font-display font-extrabold text-lg sm:text-xl truncate">{{ \App\Support\Fmt::bulk() ? 'Keranjang Borongan PAC' : 'Keranjang Belanja' }}</h2>
            <p id="cartCountText" class="text-xs text-slate-500 font-semibold">0 item</p>
        </div>
        <button type="button" data-close-cart class="relative z-30 flex-shrink-0 w-11 h-11 flex items-center justify-center rounded-xl bg-cream hover:bg-lime/50 active:scale-95 transition btn-press" aria-label="Tutup">
            <i class="fa-solid fa-xmark text-base pointer-events-none"></i>
        </button>
    </div>
    <div id="cartItems" class="flex-1 min-h-0 overflow-y-auto p-4 space-y-3"></div>
    <div id="cartFooter" style="padding-bottom:max(1.25rem,env(safe-area-inset-bottom))" class="hidden flex-shrink-0 border-t border-forest/10 bg-white p-5 space-y-2 rounded-t-[2rem] shadow-[0_-10px_30px_-15px_rgba(23,63,53,.25)]">
        <div class="flex justify-between text-sm text-slate-600"><span>Total Keseluruhan</span><span id="cartSubtotal" class="font-num font-semibold">Rp 0</span></div>
        <div id="cartDiscountRow" class="hidden flex justify-between text-sm text-emerald-700"><span>Diskon</span><span id="cartDiscount" class="font-num font-semibold">− Rp 0</span></div>
        <div id="cartFeeRow" class="hidden flex justify-between text-sm text-slate-600"><span>Biaya Tambahan</span><span id="cartFee" class="font-num font-semibold">Rp 0</span></div>
        <div class="flex justify-between items-end pt-2 border-t border-dashed border-forest/20">
            <span class="font-bold">Total Pembayaran</span>
            <span id="cartTotal" class="font-display font-extrabold text-2xl text-forest font-num">Rp 0</span>
        </div>
        <a id="cartCheckout" href="{{ auth()->user()?->isPac() ? route('pac.checkout') : route('checkout.show') }}" class="btn-press block text-center bg-forest text-white py-4 rounded-2xl font-bold hover:bg-deep mt-2">
            {{ auth()->user()?->isPac() ? 'Lanjut: Dokumen Warga & Bayar' : 'Lanjutkan Pembayaran' }} <i class="fa-solid fa-arrow-right ml-1"></i></a>
        <button type="button" data-clear-cart class="w-full text-xs text-slate-400 hover:text-red-500 font-semibold pt-1">Kosongkan keranjang</button>
    </div>
</aside>