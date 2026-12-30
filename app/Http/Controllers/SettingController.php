<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'setting' => Setting::current(),
            'currencies' => config('invoice.currencies'),
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $setting = Setting::current();
        $setting->update($request->validated());

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Pengaturan default penjual & rekening berhasil disimpan.');
    }
}
