<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApplicationManagementController extends Controller
{
    //daftar seluruh pengajuan
    public function index(Request $request)
    {
        $query = Application::with(['user', 'field'])
            ->withCount('members')
            ->latest();

        //filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        //pencarian nama/email pengaju
        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $applications = $query->paginate(10)->withQueryString();

        return view('admin.applications.index', compact('applications'));
    }

    //detail pengajuan
    public function show(Application $application)
    {
        $application->load([
            'user',
            'field',
            'members',
            'documents',
            'statusHistories.changedBy',
        ]);

        AuditLog::record(
            'view_application',
            'Melihat detail pengajuan #'.$application->id
        );

        return view('admin.applications.show', compact('application'));
    }

    //download dokumen pengajuan
    public function downloadDocument(Application $application, ApplicationDocument $document) 
    {
        abort_unless($document->application_id === $application->id, 404);

        $path = Storage::disk('public')->path($document->file_path);

        if (!file_exists($path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        AuditLog::record(
            'download_application_document',
            'Mengunduh dokumen ' . $document->file_name .' dari pengajuan #' . $application->id
        );

        return response()->download($path, $document->file_name);
    }
}
