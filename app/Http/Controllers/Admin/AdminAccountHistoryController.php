<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccountHistory;

class AdminAccountHistoryController extends Controller
{
    public function index()
    {
        $histories = AdminAccountHistory::with(['admin', 'targetUser'])
            ->latest()
            ->paginate(15);

        return view('admin.histories.index', compact('histories'));
    }
}