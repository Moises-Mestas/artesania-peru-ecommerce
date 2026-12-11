<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\ServeStoredImage;
use App\Models\BusinessSetting;
use App\Support\StorefrontSeo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BusinessController
{
    public function edit(): Response
    {
        $business = BusinessSetting::current();

        return Inertia::render('admin/business', ['settings' => $business->storefront() + $business->only([
            'about', 'purchase_policy', 'returns_policy', 'privacy_policy',
        ])]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('2mb'), 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['sometimes', 'boolean'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'regex:/^\+?[0-9 ()-]{6,32}$/'],
            'location' => ['nullable', 'string', 'max:220'],
            'about' => ['nullable', 'string', 'max:3000'],
            'instagram' => ['nullable', 'url:https', 'max:500'],
            'facebook' => ['nullable', 'url:https', 'max:500'],
            'tiktok' => ['nullable', 'url:https', 'max:500'],
            'purchase_policy' => ['nullable', 'string', 'max:12000'],
            'returns_policy' => ['nullable', 'string', 'max:12000'],
            'privacy_policy' => ['nullable', 'string', 'max:12000'],
        ]);

        $logo = $request->file('logo');
        $path = $logo?->store('business', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['logo' => 'No se pudo guardar el logotipo.']);
        }

        try {
            $previous = DB::transaction(function () use ($data, $path): ?string {
                $business = BusinessSetting::query()->lockForUpdate()->findOrFail(BusinessSetting::STORE);
                $previous = $business->logo_path;
                $business->fill(Arr::except($data, ['logo', 'remove_logo']));
                if ($path !== null || ($data['remove_logo'] ?? false)) {
                    $business->logo_path = $path;
                }
                $business->save();

                return $business->logo_path !== $previous ? $previous : null;
            }, attempts: 3);
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuración guardada.']);

        return to_route('admin.business.edit');
    }

    public function about(): Response
    {
        $business = BusinessSetting::current();

        $response = Inertia::render('shop/business', ['about' => $business->about, 'policies' => $business->only([
            'purchase_policy', 'returns_policy', 'privacy_policy',
        ])]);

        return StorefrontSeo::page($response, $business->name,
            filled($business->about) ? $business->about : 'Conoce nuestra tienda de artesanía peruana y sus políticas de compra.',
            route('shop.business.about', absolute: false), $business->storefront()['logo_url']);
    }

    public function logo(): StreamedResponse
    {
        return ServeStoredImage::response('local', BusinessSetting::current()->logo_path);
    }
}
