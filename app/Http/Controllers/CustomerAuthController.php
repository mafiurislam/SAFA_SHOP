<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public const REGISTERED_COOKIE = 'safa_has_registered';

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }

        $hasRegistered = (bool) $request->cookie(self::REGISTERED_COOKIE);

        return view('storefront.auth.login', compact('hasRegistered'));
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
        ], [
            'phone.required' => 'Please enter your registered mobile number.',
        ]);

        $normalized = User::normalizePhone($request->input('phone'));
        $user = User::where('phone', $normalized)
            ->orWhere('phone', trim($request->input('phone')))
            ->first();

        if (! $user) {
            return back()
                ->withInput()
                ->withErrors(['phone' => 'Phone number not matched! This number is not registered. Please enter the registered mobile number or register first.']);
        }

        Auth::guard('web')->login($user, true);
        Cookie::queue(self::REGISTERED_COOKIE, '1', 60 * 24 * 365);

        return redirect()->intended(route('home'))->with('success', 'Welcome back, '.$user->name.'!');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }

        // Once registered on this device/browser, hide registration and show Login only
        if ($request->cookie(self::REGISTERED_COOKIE)) {
            return redirect()->route('customer.login');
        }

        return view('storefront.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'pincode' => ['nullable', 'string', 'max:12'],
        ], [
            'name.required' => 'Please enter your full name.',
            'phone.required' => 'Please enter your mobile number.',
            'address.required' => 'Please enter your delivery address.',
        ]);

        $normalized = User::normalizePhone($data['phone']);
        if (strlen($normalized) < 10) {
            return back()->withInput()->withErrors(['phone' => 'Please enter a valid 10-digit mobile number.']);
        }

        if (User::where('phone', $normalized)->exists()) {
            Cookie::queue(self::REGISTERED_COOKIE, '1', 60 * 24 * 365);

            return back()
                ->withInput()
                ->withErrors(['phone' => 'This phone number is already registered. Please login using your phone number.']);
        }

        $user = User::create([
            'name' => trim($data['name']),
            'phone' => $normalized,
            'address' => trim($data['address']),
            'pincode' => trim((string) ($data['pincode'] ?? session('delivery_pincode', '713409'))),
        ]);

        Auth::guard('web')->login($user, true);
        Cookie::queue(self::REGISTERED_COOKIE, '1', 60 * 24 * 365);

        return redirect()->intended(route('home'))->with('success', 'Registration complete! Your account is now open.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();
        // Keep REGISTERED_COOKIE so next visit shows Login only (no Registration)
        Cookie::queue(self::REGISTERED_COOKIE, '1', 60 * 24 * 365);

        return redirect()->route('customer.login')->with('success', 'You have been logged out. Enter your registered mobile number to login again.');
    }

    public function orders(): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (! $user) {
            session(['url.intended' => route('customer.orders')]);

            return redirect()->route(request()->cookie(self::REGISTERED_COOKIE) ? 'customer.login' : 'customer.register');
        }

        $orders = Order::with('items')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->paginate(10);

        return view('storefront.account.orders', compact('user', 'orders'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (! $user) {
            return redirect()->route('customer.login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'pincode' => ['nullable', 'string', 'max:12'],
        ]);

        $user->update($data);

        return back()->with('success', 'Profile & delivery address updated.');
    }
}
