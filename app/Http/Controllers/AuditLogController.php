<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index()
    {
        $logs = AuditLog::with('user')->latest()->paginate(min(500, max(10, (int) request('per_page', 25))));
        return view('audit.index', compact('logs'));
    }
}
