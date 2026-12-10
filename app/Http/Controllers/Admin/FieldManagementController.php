<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Field;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class FieldManagementController extends Controller
{
    public function index()
    {
        $fields = Field::query()
            ->addSelect([
                'applicants_count' => DB::table('application_members')
                ->join('applications', 'application_members.application_id', '=', 'applications.id')
                ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = fields.id')
                ->selectRaw('COUNT(application_members.id)')
            ])
            ->orderBy('name')
            ->paginate(10);

        return view('admin.fields.index', compact('fields'));
    }

    public function create()
    {
        return view('admin.fields.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:fields,name'],
            'description' => ['nullable', 'string'],
            'quota' => ['required', 'integer', 'min:0'],
        ]);

        $field = Field::create([
            ...$validated,
            'is_active' => true,
        ]);

        AuditLog::record(
            'create_field',
            'Menambahkan bidang: ' . $field->name
        );

        return redirect()
            ->route('admin.fields.index')
            ->with('success', 'Bidang berhasil ditambahkan.');
    }

    public function edit(Field $field)
    {
        return view('admin.fields.edit', compact('field'));
    }

    public function update(Request $request, Field $field)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('fields', 'name')->ignore($field->id),
            ],
            'description' => ['nullable', 'string'],
            'quota' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($field, $validated) {
        $currentField = Field::whereKey($field->id)
            ->lockForUpdate()
            ->firstOrFail();

        $usedQuota = DB::table('application_members')
            ->join(
                'applications',
                'application_members.application_id',
                '=',
                'applications.id'
            )
           ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = ?',
                      [$currentField->id]
            )
            ->whereIn('applications.status', ['pending', 'accepted'])
            ->count();

        if ($validated['quota'] < $usedQuota) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'quota' => "Kuota tidak boleh kurang dari {$usedQuota} peserta yang sedang menggunakan kuota."
            ]);
        }

        $oldQuota = $currentField->quota;

        $currentField->update($validated);

        AuditLog::record(
            'update_field',
            "Memperbarui bidang {$currentField->name}. Kuota: {$oldQuota} menjadi {$validated['quota']}."
        );
    });

        return redirect()
            ->route('admin.fields.index')
            ->with('success', 'Bidang berhasil diperbarui.');
    }

    public function toggleStatus(Field $field)
    {
        $field->is_active = !$field->is_active;
        $field->save();

        AuditLog::record(
            $field->is_active ? 'activate_field' : 'deactivate_field',
            ($field->is_active ? 'Mengaktifkan' : 'Menonaktifkan')
                . ' bidang: ' . $field->name
        );

        return back()->with('success', 'Status bidang berhasil diperbarui.');
    }

    public function updateQuota(Request $request, Field $field)
    {
        $validated = $request->validate([
            'quota' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($field, $validated) {
            $currentField = Field::whereKey($field->id)
                ->lockForUpdate()
                ->firstOrFail();

            $usedQuota = DB::table('application_members')
                ->join(
                    'applications',
                    'application_members.application_id',
                    '=',
                    'applications.id'
                )
                ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = ?',
                           [$currentField->id]
                )
                ->whereIn('applications.status', ['pending', 'accepted'])
                ->count();

            if ($validated['quota'] < $usedQuota) {
                throw ValidationException::withMessages([
                    'quota' => "Kuota tidak boleh kurang dari {$usedQuota} peserta yang sedang menggunakan kuota."
                ]);
            }

            $oldQuota = $currentField->quota;

            $currentField->update([
                'quota' => $validated['quota'],
            ]);

            AuditLog::record(
                'update_field_quota',
                "Mengubah kuota bidang {$currentField->name} dari {$oldQuota} menjadi {$validated['quota']}."
            );
        });

        return back()->with('success', 'Kuota bidang berhasil diperbarui.');
    }

    
    public function destroy(Field $field)
    {
        //Periksa apakah bidang masih menjadi bidang utama pengajuan.
        $hasApplications = $field->applications()->exists();

        //Periksa apakah ada anggota yang menggunakan bidang ini (asli/pindahan)
        $hasMembers = DB::table('application_members')
            ->join(
                'applications',
                'application_members.application_id',
                '=',
                'applications.id'
            )
            ->where(function ($query) use ($field) {
                $query->where('application_members.field_id', $field->id)
                    ->orWhere(function ($query) use ($field) {
                        $query->whereNull('application_members.field_id')
                            ->where('applications.field_id', $field->id);
                    });
            })
            ->exists();

        if ($hasApplications || $hasMembers) {
            return back()->with(
                'error',
                'Bidang tidak dapat dihapus karena masih memiliki data pengajuan atau peserta, termasuk peserta pindahan.'
            );
        }

        AuditLog::record(
            'delete_field',
            'Menghapus bidang: ' . $field->name
        );

        $field->delete();

        return back()->with(
            'success',
            'Bidang berhasil dihapus.'
        );
    }
}
