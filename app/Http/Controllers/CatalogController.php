<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const PRICE = ['murah' => [0, 49999], 'sedang' => [50000, 200000], 'mahal' => [200001, null]];

    private const SORT = ['terbaru', 'termurah', 'termahal', 'rating'];

    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'harga' => ['nullable', 'in:'.implode(',', array_keys(self::PRICE))],
            'rating' => ['nullable', 'in:4.5,4.8'],
            'urut' => ['nullable', 'in:'.implode(',', self::SORT)],
        ]);

        $query = Service::published()->withStats()->with(['provider', 'category']);

        if (! empty($f['q'])) {
            // Tanda % dan _ di-escape agar pengguna tidak bisa membuat pola LIKE sendiri. Nilai tetap lewat parameter binding.
            $term = '%'.addcslashes($f['q'], '%_\\').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('description', 'like', $term)
                ->orWhereHas('provider', fn ($p) => $p->where('display_name', 'like', $term)));
        }
        if (! empty($f['kategori'])) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $f['kategori']));
        }
        if (! empty($f['harga'])) {
            [$min, $max] = self::PRICE[$f['harga']];
            $query->where('price', '>=', $min);
            if ($max !== null) {
                $query->where('price', '<=', $max);
            }
        }
        if (! empty($f['rating'])) {
            // Subquery agregat (bukan HAVING pada query utama) supaya total paginasi valid. Dibandingkan dalam persepuluhan (bilangan bulat) agar sama di MySQL dan SQLite.
            $query->whereIn('id', Review::query()->select('service_id')->groupBy('service_id')->havingRaw('AVG(rating) * 10 >= ?', [(int) round((float) $f['rating'] * 10)]));
        }

        match ($f['urut'] ?? 'terbaru') {
            'termurah' => $query->orderBy('price')->orderByDesc('id'),
            'termahal' => $query->orderByDesc('price')->orderByDesc('id'),
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        return view('catalog.index', [
            'services' => $query->paginate(9)->withQueryString(),
            'categories' => Category::active()->get(),
            'f' => $f,
        ]);
    }

    public function show(string $slug): View
    {
        $service = Service::findPublishedBySlug($slug);
        $service->load(['provider', 'category'])->loadAvg('reviews', 'rating')->loadCount('reviews');

        return view('catalog.show', [
            'service' => $service,
            'reviews' => $service->reviews()->with('order:id,customer_name')->latest()->limit(10)->get(),
            'portfolio' => PortfolioItem::query()
                ->where('provider_id', $service->provider_id)->whereNull('archived_at')
                ->where(fn ($q) => $q->whereNull('service_id')->orWhere('service_id', $service->id))
                ->orderBy('display_order')->limit(6)->get(),
            'reasons' => config('mingle.reports.reasons'),
        ]);
    }
}
