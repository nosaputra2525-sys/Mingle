<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Services\ProviderProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('provider.profile', ['profile' => $request->user()->providerProfile->load('photo')]);
    }

    public function update(ProfileRequest $request, ProviderProfileService $profiles): RedirectResponse
    {
        $profiles->update($request->user(), $request->safe()->except('photo'), $request->file('photo'));

        return redirect()->route('provider.profile')->with('status', 'Profil diperbarui.');
    }
}
