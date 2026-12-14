<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $stats = [
            'leaders' => DB::table('leaders')->count(),
            'career_records' => DB::table('career_history')->count(),
            'education_records' => DB::table('education_training')->count(),
            'provinces' => DB::table('career_history')->whereNotNull('province')->where('province', '<>', '')->distinct('province')->count('province'),
        ];

        return view('public.home', compact('stats'));
    }
}
