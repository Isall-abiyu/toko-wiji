<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $orders = $this->completedOrdersQuery($validated['from'] ?? null, $validated['to'] ?? null)->get();

        $summary = [
            'count' => $orders->count(),
            'subtotal' => (float) $orders->sum('subtotal'),
            'discount' => (float) $orders->sum('discount_amount'),
            'tax' => (float) $orders->sum('tax_amount'),
            'shipping' => (float) $orders->sum('shipping_cost'),
            'total' => (float) $orders->sum('total_amount'),
        ];

        return view('admin.reports.index', [
            'orders' => $orders,
            'summary' => $summary,
            'from' => $validated['from'] ?? '',
            'to' => $validated['to'] ?? '',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $orders = $this->completedOrdersQuery($validated['from'] ?? null, $validated['to'] ?? null)->get();

        $escapeCsv = static function ($value): string {
            $str = (string) $value;
            if (preg_match('/^[=+\-@]/', $str)) {
                $str = "'" . $str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($orders, $escapeCsv) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM untuk Excel

            fputcsv($handle, [
                'Nomor Pesanan',
                'Tanggal Selesai',
                'Pelanggan',
                'Metode Pengiriman',
                'Subtotal',
                'Diskon',
                'Pajak 0,5%',
                'Jarak (km)',
                'Ongkir',
                'Total Pembayaran',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $escapeCsv($order->order_number),
                    $escapeCsv($order->completed_at?->format('Y-m-d H:i:s') ?? ''),
                    $escapeCsv($order->recipient_name),
                    $escapeCsv($order->deliveryLabel()),
                    (int) $order->subtotal,
                    (int) $order->discount_amount,
                    (int) $order->tax_amount,
                    $order->shipping_distance !== null ? number_format((float) $order->shipping_distance, 3, '.', '') : '0',
                    (int) $order->shipping_cost,
                    (int) $order->total_amount,
                ]);
            }

            fclose($handle);
        }, 'laporan-penjualan-mba-wiji.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function completedOrdersQuery(?string $from, ?string $to)
    {
        $query = Order::query()
            ->with('items')
            ->where('status', Order::STATUS_SELESAI);

        if (! empty($from)) {
            $query->whereDate('completed_at', '>=', $from);
        }
        if (! empty($to)) {
            $query->whereDate('completed_at', '<=', $to);
        }

        return $query->orderByDesc('completed_at')->orderByDesc('id');
    }
}
