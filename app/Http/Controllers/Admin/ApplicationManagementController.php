<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\ApplicationDocument;
use App\Models\Field;
use App\Models\ApplicationMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ApplicationManagementController extends Controller
{
    //daftar seluruh pengajuan
    public function index(Request $request)
    {
        $query = Application::with(['user', 'field', 'members.field'])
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
            'members.field',
            'documents',
            'statusHistories.changedBy',
        ]);

        $fields = Field::where('is_active', true)
            ->orderBy('name')
            ->get();

        AuditLog::record(
            'view_application_detail',
            'Melihat detail pengajuan #'.$application->id
        );

        return view('admin.applications.show', compact('application', 'fields'));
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

    //terima / tolak pengajuan
    public function updateStatus(Request $request, Application $application)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:accepted,rejected'],
            'notes' => ['nullable', 'required_if:status,rejected', 'string', 'max:2000'],
        ], [
            'status.required' => 'Status pengajuan harus dipilih.',
            'notes.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        DB::transaction(function () use ($application, $validated) {

            $currentApplication = Application::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($currentApplication->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diproses sebelumnya.',
                ]);
            }

            $oldStatus = $currentApplication->status;
            $newStatus = $validated['status'];
            $notes = $validated['notes'] ?? null;

            $currentApplication->update([
                'status' => $newStatus,
                'notes' => $notes,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $currentApplication->statusHistories()->create([
                'changed_by' => Auth::id(),
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'notes' => $notes,
            ]);

            AuditLog::record(
                'process_application',
                "Mengubah status pengajuan #{$currentApplication->id} dari {$oldStatus} menjadi {$newStatus}"
            );
        });

        return redirect()
            ->route('admin.applications.show', $application)
            ->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    //Pindah anggota ke bidang lain
    public function moveMembers(Request $request, Application $application)
    {
        $validated = $request->validate([
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['required', 'integer', 'distinct', 'exists:application_members,id'],
            'field_id' => ['required', 'exists:fields,id'],
        ], [
            'member_ids.required' => 'Pilih minimal satu anggota yang ingin dipindahkan.',
            'field_id.required' => 'Pilih bidang tujuan.',
        ]);

        DB::transaction(function () use ($application, $validated) {

            $currentApplication = Application::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($currentApplication->status !== 'pending') {
                throw ValidationException::withMessages([
                    'member_ids' => 'Anggota hanya bisa dipindahkan dari pengajuan yang masih menunggu.',
                ]);
            }

            $field = Field::where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['field_id']);

            $members = ApplicationMember::where('application_id', $currentApplication->id)
                ->whereIn('id', $validated['member_ids'])
                ->lockForUpdate()
                ->get();

            if ($members->count() !== count($validated['member_ids'])) {
                throw ValidationException::withMessages([
                    'member_ids' => 'Anggota yang dipilih tidak valid.',
                ]);
            }

            foreach ($members as $member) {
                $currentFieldId = $member->field_id ?? $currentApplication->field_id;

                if ($currentFieldId == $field->id) {
                    throw ValidationException::withMessages([
                        'field_id' => 'Pilih bidang yang berbeda dari bidang anggota saat ini.',
                    ]);
                }
            }

            //Hitung anggota yang menggunakan kuota bidang tujuan.
            $usedQuota = ApplicationMember::query()
                ->join('applications', 'applications.id', '=', 'application_members.application_id')
                ->whereIn('applications.status', ['pending', 'accepted'])
                ->whereRaw(
                    'COALESCE(application_members.field_id, applications.field_id) = ?',
                    [$field->id]
                )
                ->count();

            $requestedQuota = $members->count();
            $remainingQuota = max(0, $field->quota - $usedQuota);

            if ($requestedQuota > $remainingQuota) {
                throw ValidationException::withMessages([
                    'field_id' => "Kuota bidang {$field->name} tidak mencukupi. Sisa kuota: {$remainingQuota} orang.",
                ]);
            }

            //Pindahkan anggota yang dipilih.
            foreach ($members as $member) {
                $member->update([
                    'field_id' => $field->id,
                ]);
            }

            AuditLog::record(
                'move_application_members',
                "Memindahkan {$requestedQuota} anggota dari pengajuan #{$currentApplication->id} ke bidang {$field->name}."
            );
        });

        return redirect()
            ->route('admin.applications.show', $application)
            ->with('success', 'Anggota terpilih berhasil dipindahkan ke bidang tujuan.');
    }
}
