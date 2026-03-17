<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    // 1. TAMPILKAN SEMUA BARANG
    public function index(Request $request)
    {
        // Mulai query dan panggil relasi kategori
        $query = Item::with('category');

        // Jika ada pencarian nama barang di URL (?name=spidol)
        if ($request->has('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        // Pagination (Batasi 5 data per halaman)
        $items = $query->latest()->paginate(5);

        return response()->json([
            'message' => 'Daftar Barang', 
            'data' => $items
        ], 200);
    }

    // 2. TAMBAH BARANG & UPLOAD FOTO
    public function store(Request $request)
    {
        // Validasi inputan
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048', // Wajib gambar & max 2MB
            'stock' => 'required|integer',
            'description' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Proses Upload Gambar
        $image = $request->file('image');
        $image->storeAs('public/items', $image->hashName()); // Simpan di folder storage/app/public/items

        // Simpan data ke database
        $item = Item::create([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'image' => $image->hashName(), // Simpan nama filenya saja
            'stock' => $request->stock,
            'description' => $request->description
        ]);

        return response()->json(['message' => 'Barang berhasil ditambahkan', 'data' => $item], 201);
    }
}