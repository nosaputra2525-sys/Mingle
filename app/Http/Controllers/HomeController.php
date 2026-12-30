<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::active()
            ->withCount(['services as published_count' => fn ($q) => $q->published()])
            ->get();

        $featured = Service::published()->withStats()
            ->with(['provider', 'category'])
            ->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count')->latest('id')
            ->limit(6)->get();

        return view('home', compact('categories', 'featured'));
    }

    public function becomeProvider(): View
    {
        return view('pages.become-provider');
    }
}
