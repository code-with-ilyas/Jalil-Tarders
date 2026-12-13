<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    public function sendReminder(Request $request, Customer $customer, WhatsAppService $whatsApp)
    {
        $liveDue = (float) $customer->sales()->sum('due_amount');
        $amount  = (float) $request->input('baqaya_amount', $liveDue > 0 ? $liveDue : ($customer->baqaya_amount ?? 0));
        
        if ($amount <= 0) {
            return response()->json(['success' => false, 'message' => 'Baqaya amount required.']);
        }

        $result = $whatsApp->sendBaqayaReminder($customer, $amount);

        return response()->json($result);
    }
}