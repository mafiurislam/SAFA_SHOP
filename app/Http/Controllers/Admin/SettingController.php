<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryArea;
use App\Models\SiteSetting;
use App\Services\RazorpayService;
use App\Services\ShiprocketService;
use App\Support\QrImageValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = SiteSetting::getAllCached();
        $deliveryAreas = DeliveryArea::orderBy('area_name')->get();

        return view('admin.settings.index', compact('settings', 'deliveryAreas'));
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $keys = [
            'store_name',
            'topbar_location_text',
            'support_phone',
            'footer_phones',
            'support_email',
            'whatsapp_number',
            'store_address',
            'primary_color',
            'secondary_color',
            'copyright_text',
            'powered_by_text',
            'google_play_url',
            'app_store_url',
            'delivery_fee',
            'free_delivery_above',
            'policy_privacy',
            'policy_refund',
            'policy_shipping',
            'policy_terms',
        ];

        $pairs = [];
        foreach ($keys as $k) {
            if ($request->has($k)) {
                $pairs[$k] = (string) $request->input($k, '');
            }
        }

        if ($request->hasFile('logo_file')) {
            $pairs['logo_path'] = store_upload_public_file($request->file('logo_file'), 'site');
        }
        if ($request->hasFile('favicon_file')) {
            $pairs['favicon_path'] = store_upload_public_file($request->file('favicon_file'), 'site');
        }

        SiteSetting::setMany($pairs);

        return back()->with('success', 'Website settings updated successfully! Storefront header, footer & branding updated live.');
    }

    public function storeDeliveryArea(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'area_name' => 'required|string|max:120',
            'pincode' => 'required|string|max:15',
        ]);

        DeliveryArea::create([
            'area_name' => strtoupper(trim($data['area_name'])),
            'pincode' => trim($data['pincode']),
            'is_active' => true,
        ]);

        return back()->with('success', 'Delivery area added!');
    }

    public function deleteDeliveryArea(DeliveryArea $area): RedirectResponse
    {
        $area->delete();

        return back()->with('success', 'Delivery area removed.');
    }

    public function integrations(): View
    {
        $settings = SiteSetting::getAllCached();

        return view('admin.settings.integrations', compact('settings'));
    }

    public function updateIntegrations(Request $request): RedirectResponse
    {
        $request->validate([
            'qr_image_file' => 'nullable|image|max:10240',
            'qr_decoded_payload' => 'nullable|string|max:1000',
            'upi_id' => 'nullable|string|max:120',
            'upi_payee_name' => 'nullable|string|max:120',
        ]);

        $razorpayKeyId = trim((string) $request->input('razorpay_key_id', ''));
        $razorpayKeySecret = trim((string) $request->input('razorpay_key_secret', ''));
        $shiprocketEmail = trim((string) $request->input('shiprocket_email', ''));
        $shiprocketPassword = trim((string) $request->input('shiprocket_password', ''));

        $qrImagePath = (string) store_setting('qr_image_path', '');
        $qrDecodedPayload = trim((string) $request->input('qr_decoded_payload', ''));

        if ($request->hasFile('qr_image_file')) {
            $qrFile = $request->file('qr_image_file');
            $binary = (string) @file_get_contents($qrFile->getRealPath());

            if (! QrImageValidator::isValidQrImage($binary, $qrDecodedPayload)) {
                return back()
                    ->withErrors(['qr_image_file' => 'Invalid file! Only a valid, scannable QR Code image can be uploaded. Normal photos or non-QR images are not allowed.'])
                    ->withInput();
            }

            $qrImagePath = store_upload_public_file($qrFile, 'site');
        } elseif ($qrDecodedPayload === '') {
            $qrDecodedPayload = (string) store_setting('qr_decoded_payload', '');
        }

        $parsedUpi = QrImageValidator::parseUpiPayload($qrDecodedPayload);
        $upiId = trim((string) $request->input('upi_id', ''));
        if ($upiId === '' && $parsedUpi['upi_id'] !== '') {
            $upiId = $parsedUpi['upi_id'];
        }

        $upiPayeeName = trim((string) $request->input('upi_payee_name', ''));
        if ($upiPayeeName === '' && $parsedUpi['payee_name'] !== '') {
            $upiPayeeName = $parsedUpi['payee_name'];
        }
        if ($upiPayeeName === '') {
            $upiPayeeName = (string) store_setting('store_name', 'Safa Shop');
        }

        SiteSetting::setMany([
            'cod_enabled' => $request->boolean('cod_enabled') ? '1' : '0',
            'razorpay_enabled' => $request->boolean('razorpay_enabled') ? '1' : '0',
            'razorpay_key_id' => $razorpayKeyId,
            'razorpay_key_secret' => $razorpayKeySecret,
            'qr_enabled' => $request->boolean('qr_enabled') ? '1' : '0',
            'qr_image_path' => $qrImagePath,
            'qr_decoded_payload' => $qrDecodedPayload,
            'upi_id' => $upiId,
            'upi_payee_name' => $upiPayeeName,
            'shiprocket_enabled' => $request->boolean('shiprocket_enabled') ? '1' : '0',
            'shiprocket_email' => $shiprocketEmail,
            'shiprocket_password' => $shiprocketPassword,
            'shiprocket_pickup_location' => trim((string) $request->input('shiprocket_pickup_location', 'Primary')) ?: 'Primary',
            'shiprocket_token' => '',
        ]);

        return back()->with('success', 'Payment & Shiprocket integration settings saved!');
    }

    public function testRazorpay(RazorpayService $razorpay): RedirectResponse
    {
        $keyId = (string) store_setting('razorpay_key_id', '');
        $keySecret = (string) store_setting('razorpay_key_secret', '');

        if (! $keyId || ! $keySecret) {
            return back()->withErrors(['razorpay' => 'Please enter and save Razorpay Key ID and Key Secret first.']);
        }

        $res = $razorpay->testCredentials($keyId, $keySecret);
        if ($res['ok']) {
            return back()->with('success', $res['message']);
        }

        return back()->withErrors(['razorpay' => $res['message']]);
    }

    public function testShiprocket(ShiprocketService $shiprocket): RedirectResponse
    {
        try {
            $shiprocket->authenticate();

            return back()->with('success', 'Shiprocket API authenticated successfully! Ready to sync orders.');
        } catch (\Throwable $e) {
            return back()->withErrors(['shiprocket' => $e->getMessage()]);
        }
    }

    public function updateAdminPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'new_username' => 'required|string|min:4|max:50',
            'new_password' => 'nullable|string|min:6|max:80',
        ]);

        $admin = Auth::guard('admin')->user();
        $admin->username = trim($data['new_username']);
        if (! empty($data['new_password'])) {
            $admin->password = Hash::make($data['new_password']);
        }
        $admin->save();

        return back()->with('success', 'Admin credentials updated.');
    }
}
