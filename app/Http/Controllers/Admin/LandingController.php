<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function edit(): View
    {
        $values = [];
        foreach (array_keys(SiteContentService::KEYS) as $key) {
            $values[SiteContentService::formKey($key)] = SiteSetting::get($key, '');
        }

        return view('admin.landing', ['v' => $values]);
    }

    public function update(Request $request, SiteContentService $content): RedirectResponse
    {
        $content->update($request->user(), $request->all());

        return redirect()->route('admin.landing')->with('status', 'Konten situs diperbarui.');
    }
}
