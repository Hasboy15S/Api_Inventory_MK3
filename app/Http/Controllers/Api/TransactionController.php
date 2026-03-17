<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    // 1. TAMPILKAN RIWAYAT TRANSAKSI
    public function index()
    {
        // Ambil data transaksi beserta nama user dan nama barangnya
        $transactions = Transaction::with(['user', 'item'])->latest()->get();
        return response()->json(['message' => 'Riwayat Transaksi', 'data' => $transactions], 200);
    }

    // 2. CATAT TRANSAKSI (PINJAM / KEMBALI)
    public function store(Request $request)
    {
        // Validasi input
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|exists:items,id',
            'type' => 'required|in:pinjam,kembali',
            'quantity' => 'required|integer|min:1',
            'transaction_date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Cari barang yang mau dipinjam/dikembalikan
        $item = Item::find($request->item_id);

        // LOGIKA UPDATE STOK
        if ($request->type === 'pinjam') {
            // Cek apakah stok cukup
            if ($item->stock < $request->quantity) {
                return response()->json(['message' => 'Stok barang tidak mencukupi!'], 400);
            }
            // Kurangi stok
            $item->stock -= $request->quantity;
        } else if ($request->type === 'kembali') {
            // Tambah stok
            $item->stock += $request->quantity;
        }

        // Simpan perubahan stok ke database barang
        $item->save();

        // Catat ke tabel transaksi
        $transaction = Transaction::create([
            'user_id' => Auth::id(), // Otomatis ambil ID dari user yang sedang login pakai Token!
            'item_id' => $request->item_id,
            'type' => $request->type,
            'quantity' => $request->quantity,
            'transaction_date' => $request->transaction_date
        ]);

        return response()->json([
            'message' => 'Transaksi berhasil dicatat!', 
            'data' => $transaction
        ], 201);
    }
}