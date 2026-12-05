<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OrderTrackingController extends Controller
{
    /**
     * Halaman utama tracking.
     */
    public function index()
    {
        $phone = session('tracking_phone');
        $orders = collect();

        if ($phone) {
            $orders = $this->getOrders($phone);
        }

        return view('home-page.order.tracking', compact('phone', 'orders'));
    }

    /**
     * Pencarian berdasarkan nomor WhatsApp.
     */
    public function search(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'regex:/^[0-9+\-\s]{9,20}$/'],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
        ]);

        $phone = $this->normalizePhone($request->phone);

        if (strlen($phone) < 10 || strlen($phone) > 15) {
            return back()
                ->withErrors(['phone' => 'Nomor WhatsApp tidak valid.'])
                ->withInput();
        }

        session(['tracking_phone' => $phone]);

        return redirect()->route('order.tracking');
    }

    /**
     * Refresh data pesanan melalui AJAX.
     */
    public function refresh()
    {
        $phone = session('tracking_phone');

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masukkan nomor WhatsApp terlebih dahulu.'
            ], 401);
        }

        $orders = $this->getOrders($phone);

        return response()->json([
            'success' => true,
            'html' => view('order.partials.tracking-orders', compact('orders'))->render(),
            'updated_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Hapus nomor dari session.
     */
    public function reset()
    {
        session()->forget('tracking_phone');

        return redirect()->route('order.tracking');
    }

    /**
     * Ambil semua pesanan nomor WhatsApp hari ini.
     */
    private function getOrders($phone)
    {
        $startDate = Carbon::today();
        $endDate = Carbon::tomorrow();

        $orders = DB::table('transactions')
            ->where('customer_hp', $phone)
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<', $endDate)
            ->orderByDesc('created_at')
            ->get();

        if ($orders->isEmpty()) {
            return $orders;
        }

        $transactionIds = $orders->pluck('transaction_id');

        $items = DB::table('transaction_items')
            ->whereIn('transaction_id', $transactionIds)
            ->get()
            ->groupBy('transaction_id');

        return $orders->map(function ($order) use ($items) {
            $order->items = $items->get($order->transaction_id, collect());

            return $order;
        });
    }

    /**
     * Normalisasi nomor WhatsApp ke format 08xxxxxxxxxx.
     */
    private function normalizePhone($phone)
    {
        $phone = preg_replace('/\D/', '', $phone);

        // Format 628xxxx menjadi 08xxxx
        if (substr($phone, 0, 2) === '62') {
            $phone = '0' . substr($phone, 2);
        }

        // Format 8xxxx menjadi 08xxxx
        elseif (substr($phone, 0, 1) === '8') {
            $phone = '0' . $phone;
        }

        return $phone;
    }
}