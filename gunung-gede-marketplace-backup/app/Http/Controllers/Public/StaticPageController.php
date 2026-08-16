<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;

class StaticPageController extends Controller
{
    public function about()
    {
        return view('public.about');
    }

    public function privacy()
    {
        return view('public.privacy');
    }

    public function terms()
    {
        return view('public.terms');
    }
}

