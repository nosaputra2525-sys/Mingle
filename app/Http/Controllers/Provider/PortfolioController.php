<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\PortfolioRequest;
use App\Models\PortfolioItem;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $portfolio) {}

    public function index(Request $request): View
    {
        $profile = $request->user()->providerProfile;

        return view('provider.portfolio', [
            'items' => $profile->portfolioItems()->whereNull('archived_at')->orderBy('display_order')->orderBy('id')->get(),
            'services' => $profile->services()->orderBy('title')->get(['id', 'title']),
            'max' => PortfolioService::MAX_ACTIVE,
        ]);
    }

    public function store(PortfolioRequest $request): RedirectResponse
    {
        $this->portfolio->add($request->user(), $request->safe()->except('image'), $request->file('image'));

        return back()->with('status', 'Portofolio ditambahkan.');
    }

    public function archive(Request $request, int $id): RedirectResponse
    {
        $this->portfolio->archive($this->mine($request, $id), $request->user());

        return back()->with('status', 'Item diarsipkan.');
    }

    public function move(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['arah' => ['required', 'in:up,down']]);
        $this->portfolio->move($this->mine($request, $id), $request->user(), $data['arah']);

        return back();
    }

    private function mine(Request $request, int $id): PortfolioItem
    {
        return $request->user()->providerProfile->portfolioItems()->findOrFail($id);
    }
}
