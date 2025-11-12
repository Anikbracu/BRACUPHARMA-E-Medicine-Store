<?php

namespace App\Http\Livewire;

use Cart;
use App\Models\Order;
use Livewire\Component;
use App\Models\Discount;
use App\Models\OrderItem;
use App\Mail\OrderReceived;
use Illuminate\Http\Request;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Checkout extends Component
{
    public $coupon_code;
    public $discount_amount = 0;
    public $coupon_error = ''; // Declare as public property

    public function applyCoupon(Request $request)
{
    $request->validate([
        'coupon_code' => 'required|string',
    ]);

    $coupon = Discount::where('code', $request->coupon_code)
        ->where('is_active', true)
        ->where(function ($query) {
            $query->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', now());
        })
        ->where(function ($query) {
            $query->whereNull('valid_until')
                  ->orWhere('valid_until', '>=', now());
        })
        ->first();

    if (!$coupon) {
        return redirect()->back()->withErrors(['coupon_error' => 'Invalid or expired coupon.']);
    }

    $cartSubtotal = str_replace(',', '', Cart::subtotal());
    $discountAmount = 0;

    if ($coupon->type === 'percentage') {
        $discountAmount = ($cartSubtotal * $coupon->value) / 100;
    } elseif ($coupon->type === 'fixed') {
        $discountAmount = $coupon->value;
    }

    // Ensure the discount does not exceed the cart total
    $discountAmount = min($discountAmount, $cartSubtotal);

    return redirect()->back()->with([
        'discount_amount' => $discountAmount,
        'coupon_code' => $request->coupon_code,
        'success' => 'Coupon applied successfully!',
    ]);
}



    public function stripeCheckout($total = null)
    {
        $total = $total ?? str_replace(',', '', Cart::total());
        $order = new Order([
            'user_id' => Auth::user()->id,
            'status' => 'pending',
            'total' => $total,
            'session_id' => 'bypass-session-' . uniqid(),
        ]);
        $order->save();

        foreach (Cart::content() as $item) {
            $price = str_replace(',', '', $item->price);
            $orderItem = new OrderItem([
                'order_id' => $order->id,
                'product_id' => $item->model->id,
                'quantity' => $item->qty,
                'price' => $price,
            ]);
            $orderItem->save();

            $product = $orderItem->product;
            if ($product->quantity >= $item->qty) {
                $product->decrement('quantity', $item->qty);
            }
        }

        return route('checkout.success', ['session_id' => $order->session_id]);
    }


    public function success(Request $request, InvoiceService $invoiceService)
    {
        $sessionId = $request->get('session_id');

        try {
            // Bypass Stripe session retrieval
            $order = Order::where('session_id', $sessionId)->first();
            if (!$order) {
                throw new NotFoundHttpException();
            }

            $customer = Auth::user(); // Simulated customer information
            if ($order->status === 'pending') {
                $order->status = 'processing';
                $order->save();
            }

            Mail::to($order->user->email)->send(new OrderReceived($order, $invoiceService->createInvoice($order)));
            Cart::destroy();

            return view('livewire.success', compact('customer'));
        } catch (\Exception $e) {
            dd($e->getMessage());
            throw new NotFoundHttpException();
        }

        return redirect()->route('home');
    }

    public function cancel()
    {
        return redirect()->route('home')->with('success', 'Your order has been canceled.');
    }

    public function makeOrder(Request $request)
    {
        $validatedRequest = $request->validate([
            'country' => 'required',
            'billing_address' => 'required',
            'city' => 'required',
            'state' => 'required',
            'phone' => 'required',
            'zipcode' => 'required|numeric',
            'order_notes' => '',
        ]);

        $user = Auth::user();
        if ($user->billingDetails === null) {
            $user->billingDetails()->create($validatedRequest);
        } else {
            $user->billingDetails()->update($validatedRequest);
        }

        // Calculate total after applying discount
        $subtotal = str_replace(',', '', Cart::total());

        $sessionUrl = $this->stripeCheckout($request->total); // Pass the discounted total to the checkout

        return redirect($sessionUrl);
    }

    public function render()
    {
        if (Cart::count() <= 0) {
            session()->flash('error', 'Your cart is empty.');
            return redirect()->route('home');
        }
        $user = Auth::user();
        $billingDetails = $user->billingDetails;
        $coupon_error = $this->coupon_error;
        $coupon_code = $this->coupon_code;
        $discount_amount = $this->discount_amount;
        return view('livewire.checkout', compact('billingDetails', 'coupon_error', 'coupon_code', 'discount_amount'));
    }
}
