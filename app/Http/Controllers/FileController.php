<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\ShipmentProof;
use App\Models\WargaImport;
use Illuminate\Support\Facades\Storage;

/** Penyajian berkas privat (bukti kirim, bukti bayar QRIS, dokumen warga) dengan otorisasi per role. */
class FileController extends Controller
{
    public function proof(ShipmentProof $proof)
    {
        $u = auth()->user();
        $ok = $u->isAdmin() || $u->isOwner()
            || ($u->isStokis() && $proof->distribution->warehouse->user_id === $u->id);
        abort_unless($ok, 403);
        abort_unless(Storage::disk('local')->exists($proof->path), 404);
        return Storage::disk('local')->response($proof->path);
    }

    public function paymentProof(Payment $payment)
    {
        $u = auth()->user();
        abort_unless($u && ($u->isAdmin() || $u->isOwner()), 403);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);
        return Storage::disk('local')->response($payment->proof_path);
    }

    public function wargaFile(WargaImport $import)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        abort_unless(Storage::disk('local')->exists($import->stored_path), 404);
        return Storage::disk('local')->download($import->stored_path, $import->original_name);
    }
}