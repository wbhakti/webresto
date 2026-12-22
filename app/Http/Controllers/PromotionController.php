<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Promotion;
use App\Models\PromotionProduct;
use App\Models\PromotionCategory;
use App\Models\Product;
use App\Models\Category;

class PromotionController extends Controller {
    // ============== Discount ==============
    public function MasterPromotions()
    {
        try {

            if (!session()->has('user_id')) {
                return redirect()->route('Login')->with('error', 'You must be logged in to access the menu.');
            }

            $dataPromotion = Promotion::get();
            $dataProducts = Product::get();
            $dataCatagories = Category::get();

            return view('sb-admin-2/masterpromotions', [
                'promotions' => $dataPromotion,
                'products' => $dataProducts,
                'categories' => $dataCatagories
            ]);

        } catch (\Exception $e) {
            Log::error('Gagal memuat data promo: ' . $e->getMessage());
            return redirect()->route('MasterPromotions')->with('error', 'gagal load promo');
        }
    }

    public function show($id)
    {
        // $promotion = Promotion::findOrFail($id);
        $promotion = Promotion::with([
            'products',
            'categories'
        ])->findOrFail($id);
        return response()->json($promotion);
    }

    
    public function AddPromotions(Request $request)
    {
        try {

            if (!session()->has('user_id')) {
                return redirect()->route('Login')
                    ->with('error', 'You must be logged in to access the menu.');
            }

            $request->validate([
                'promotion_method' => 'required|in:automatic,voucher',
                'code' => 'nullable|required_if:promotion_method,voucher|string|max:45|unique:promotions,code',
                'name' => 'required|string|max:150',
                'description' => 'nullable|string|max:150',
                'promo_type' => 'required|in:percentage,fixed',
                'promo_value' => 'required|numeric|min:0',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i',
                'scope' => 'required|in:all,category,product',
                'category_ids' => 'required_if:scope,category|array',
                'category_ids.*' => 'integer',
                'product_ids' => 'required_if:scope,product|array',
                'product_ids.*' => 'integer',
            ]);

            DB::transaction(function () use ($request) {

                $now = Carbon::now();

                // Promo otomatis tidak menggunakan kode voucher.
                $code = $request->promotion_method === 'voucher'
                    ? strtoupper(trim($request->code))
                    : null;

                $promotion = Promotion::create([
                    'code'             => $code,
                    'promotion_method' => $request->promotion_method,
                    'name'             => $request->name,
                    'description'      => $request->description,
                    'type'             => $request->promo_type,
                    'value'            => $request->promo_value,
                    'start_at'         => $request->start_time,
                    'end_at'           => $request->end_time,
                    'is_active'        => true,
                    'scope'            => $request->scope,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);

                // Simpan relasi kategori.
                if ($request->scope === 'category') {

                    foreach ($request->category_ids ?? [] as $categoryId) {
                        $promotion->categories()->create([
                            'category_id' => $categoryId,
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ]);
                    }
                }

                // Simpan relasi produk.
                if ($request->scope === 'product') {

                    foreach ($request->product_ids ?? [] as $productId) {
                        $promotion->products()->create([
                            'product_id' => $productId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            });

            return redirect()->route('MasterPromotions')
                ->with('success', 'Berhasil tambah promo');

        } catch (\Throwable $e) {

            Log::error('Gagal tambah promo: ' . $e->getMessage());

            return redirect()->route('MasterPromotions')
                ->with('error', 'Gagal simpan promo: ' . $e->getMessage());
        }
    }
    
    public function EditPromotions(Request $request)
    {
        try {

            if (!session()->has('user_id')) {
                return redirect()->route('Login')
                    ->with('error', 'You must be logged in to access the menu.');
            }

            // EDIT PROMO
            if ($request->input('proses') === 'edit') {

                $request->validate([
                    'id_promo' => 'required|integer|exists:promotions,id',
                    'promotion_method' => 'required|in:automatic,voucher',
                    'code' => [
                        'nullable',
                        'required_if:promotion_method,voucher',
                        'string',
                        'max:45',
                        'unique:promotions,code,' . $request->id_promo . ',id',
                    ],
                    'name' => 'required|string|max:150',
                    'description' => 'nullable|string|max:150',
                    'promo_type' => 'required|in:percentage,fixed',
                    'promo_value' => 'required|numeric|min:0',
                    'start_time' => 'required|date_format:H:i',
                    'end_time' => 'required|date_format:H:i',
                    'scope' => 'required|in:all,category,product',
                    'category_ids' => 'required_if:scope,category|array',
                    'category_ids.*' => 'integer',
                    'product_ids' => 'required_if:scope,product|array',
                    'product_ids.*' => 'integer',
                ]);

                DB::transaction(function () use ($request) {

                    $now = Carbon::now();

                    $promotion = Promotion::findOrFail($request->id_promo);

                    // Promo otomatis tidak menggunakan kode.
                    $code = $request->promotion_method === 'voucher'
                        ? strtoupper(trim($request->code))
                        : null;

                    // Update data promo.
                    $promotion->update([
                        'code'             => $code,
                        'promotion_method' => $request->promotion_method,
                        'name'             => $request->name,
                        'description'      => $request->description,
                        'type'             => $request->promo_type,
                        'value'            => $request->promo_value,
                        'scope'            => $request->scope,
                        'start_at'         => $request->start_time,
                        'end_at'           => $request->end_time,
                        'updated_at'       => $now,
                    ]);

                    // Hapus relasi lama.
                    PromotionProduct::where('promotion_id', $promotion->id)->delete();

                    PromotionCategory::where('promotion_id', $promotion->id)->delete();

                    // Simpan relasi produk baru.
                    if ($request->scope === 'product') {

                        foreach ($request->product_ids ?? [] as $productId) {

                            PromotionProduct::create([
                                'promotion_id' => $promotion->id,
                                'product_id'   => $productId,
                                'created_at'   => $now,
                                'updated_at'   => $now,
                            ]);
                        }
                    }

                    // Simpan relasi kategori baru.
                    if ($request->scope === 'category') {

                        foreach ($request->category_ids ?? [] as $categoryId) {

                            PromotionCategory::create([
                                'promotion_id' => $promotion->id,
                                'category_id'  => $categoryId,
                                'created_at'   => $now,
                                'updated_at'   => $now,
                            ]);
                        }
                    }
                });

                return redirect()->route('MasterPromotions')
                    ->with('success', 'Berhasil edit data');
            }

            // DELETE PROMO
            elseif ($request->input('proses') === 'delete') {

                $promotion = Promotion::findOrFail($request->id_promo);
                $promotion->delete();

                return redirect()->route('MasterPromotions')
                    ->with('success', 'Berhasil hapus data');
            }

            return redirect()->route('MasterPromotions')
                ->with('error', 'Proses tidak valid');

        } catch (\Throwable $e) {

            Log::error('Gagal proses promo: ' . $e->getMessage());

            return redirect()->route('MasterPromotions')
                ->with('error', 'Gagal simpan data: ' . $e->getMessage());
        }
    }


    public function ActivedPromotions(Request $request)
    {
        try {
            if (!session()->has('user_id')) {
                return response()->json(['success' => false, 'message' => 'You must be logged in to access the menu.'], 401);
            }

            $promotion = Promotion::findOrFail($request->row_id);

            $promotion->update([
                'is_active' => !$promotion->is_active
            ]);

            return redirect()->route('MasterPromotions')->with('success', 'berhasil ubah status promo');

        } catch (\Exception $e) {
            Log::error('Gagal proses data: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan sistem'], 500);
        }
    }
}