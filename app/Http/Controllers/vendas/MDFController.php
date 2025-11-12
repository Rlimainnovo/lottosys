<?php

namespace App\Http\Controllers\vendas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class MDFController extends Controller
{

    public function index()
    {
        return view('mdf.mdf');
    }

    public function newMdf(): View
    {
        return view('mdf.add_mdf');
    }

    public function createMdf(Request $request)
    {
        
    }
    //
}
