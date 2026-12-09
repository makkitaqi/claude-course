<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * مشترياتي: طلبات الطالب وحالة كل منها ومقدار الضريبة المضمّنة.
     */
    public function __invoke(Request $request): View
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->with('coupon')->latest()->latest('id')->get(),
            'vatRate' => (float) config('platform.vat_rate', 15),
        ]);
    }
}
