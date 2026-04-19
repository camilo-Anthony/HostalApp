<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest('created_at');

        if ($request->filled('module')) {
            $query->byModule($request->module);
        }
        if ($request->filled('user_id')) {
            $query->byUser($request->user_id);
        }
        if ($request->filled('action')) {
            $query->byAction($request->action);
        }

        $logs = $query->paginate(50);
        $users = User::orderBy('name')->get();
        $modules = AuditLog::distinct('module')->pluck('module');

        return view('audit.index', compact('logs', 'users', 'modules'));
    }
}
