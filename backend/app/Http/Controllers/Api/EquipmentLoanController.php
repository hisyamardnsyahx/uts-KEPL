<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipmentLoanRequest;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

// Tugas 8, langkah 5: kode fitur peminjaman alat, ditulis sesudah
// tesnya (langkah 4) tanpa mengubah tes itu. Aturan bisnisnya ada
// di PRD.md: stok tersedia, alat rusak tidak boleh keluar, dan satu
// peminjam maksimal 3 peminjaman aktif.
class EquipmentLoanController extends Controller
{
    public function index(): JsonResponse
    {
        $loans = EquipmentLoan::with('equipment:id,name,code')
            ->latest('borrowed_at')
            ->get();

        return response()->json(['data' => $loans]);
    }

    public function store(StoreEquipmentLoanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $alat = Equipment::findOrFail($data['equipment_id']);

        // Frontend memakai nilai rusak_ringan / rusak_berat, jadi
        // pemeriksaannya awalan "rusak", bukan sama persis "rusak".
        if (str_starts_with((string) $alat->condition, 'rusak')) {
            throw ValidationException::withMessages([
                'equipment_id' => 'Alat dalam kondisi rusak tidak bisa dipinjam.',
            ]);
        }

        if ($data['quantity'] > $alat->stokTersedia()) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok tersedia tidak cukup.',
            ]);
        }

        $aktif = EquipmentLoan::aktif()
            ->where('borrower_name', $data['borrower_name'])
            ->count();
        if ($aktif >= 3) {
            throw ValidationException::withMessages([
                'borrower_name' => 'Peminjam sudah punya 3 peminjaman aktif.',
            ]);
        }

        $loan = EquipmentLoan::create([
            'equipment_id' => $alat->id,
            'borrower_name' => $data['borrower_name'],
            'quantity' => $data['quantity'],
            'borrowed_at' => now(),
            'due_at' => $data['due_at'],
        ]);

        Log::info('equipment_loan.created', [
            'user_id' => $request->user()?->id,
            'action' => 'equipment_loan.store',
            'loan_id' => $loan->id,
            'equipment_code' => $alat->code,
            'quantity' => $loan->quantity,
            'reason' => 'peminjaman dicatat petugas',
        ]);

        return response()->json(['data' => $loan], 201);
    }

    public function returnLoan(EquipmentLoan $loan): JsonResponse
    {
        if ($loan->returned_at !== null) {
            throw ValidationException::withMessages([
                'returned_at' => 'Peminjaman ini sudah dikembalikan.',
            ]);
        }

        $loan->update(['returned_at' => now()]);

        Log::info('equipment_loan.returned', [
            'action' => 'equipment_loan.return',
            'loan_id' => $loan->id,
            'reason' => 'pengembalian dicatat petugas',
        ]);

        return response()->json(['data' => $loan->fresh()]);
    }
}
