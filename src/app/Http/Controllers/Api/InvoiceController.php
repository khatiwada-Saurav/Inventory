<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    // GET /api/sales/{sale}/invoice
    // Returns invoice data as JSON (for frontend to render a printable view)
    public function show(Sale $sale): \Illuminate\Http\JsonResponse
    {
        $settings = Setting::first();

        return response()->json([
            'sale'     => $sale->load('items'),
            'settings' => $settings,
        ]);
    }

    // GET /api/sales/{sale}/invoice/download
    // Returns a downloadable PDF file
    public function download(Sale $sale): Response
    {
        $settings = Setting::first();

        // Load the sale with all items
        $sale->load('items');

        // Pdf::loadView() renders a Blade template into a PDF
        // We pass the $sale and $settings to the template
        $pdf = Pdf::loadView('invoices.sale', [
            'sale'     => $sale,
            'settings' => $settings,
        ]);

        // Set paper to A4
        $pdf->setPaper('A4', 'portrait');

        // download() sends the PDF as a file attachment
        // stream() would open it inline in the browser
        return $pdf->download("invoice-{$sale->invoice_number}.pdf");
    }
}
