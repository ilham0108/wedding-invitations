<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        Gate::authorize('vouchers.manage');

        return view('admin.vouchers.index');
    }
}
