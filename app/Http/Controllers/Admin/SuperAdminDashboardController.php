<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SuperAdminDashboardController extends Controller
{
    public function index()
    {
        //statistik peserta berdasarkan jumlah orang
        $stats = [
            'peserta' => DB::table('users')
                ->where('role', 'peserta')
                ->count(),

            'admin_instansi' => DB::table('users')
                ->where('role', 'admin_instansi')
                ->count(),

            'super_admin' => DB::table('users')
                ->where('role', 'super_admin')
                ->count(),

            'bidang_aktif' => DB::table('fields')
                ->where('is_active', true)
                ->count(),

            'diterima' => DB::table('application_members')
                ->join('applications', 'application_members.application_id', '=', 'applications.id')
                ->where('applications.status', 'accepted')
                ->count(),

            'menunggu' => DB::table('application_members')
                ->join('applications', 'application_members.application_id', '=', 'applications.id')
                ->where('applications.status', 'pending')
                ->count(),

            'ditolak' => DB::table('application_members')
                ->join('applications', 'application_members.application_id', '=', 'applications.id')
                ->where('applications.status', 'rejected')
                ->count(),
        ];

        //statistik peserta per bidang
        $fields = DB::table('fields')
            ->select('fields.id', 'fields.name', 'fields.quota', 'fields.is_active')
            ->addSelect([
                'diterima' => DB::table('application_members')
                    ->join('applications', 'application_members.application_id', '=', 'applications.id')
                    ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = fields.id')
                    ->where('applications.status', 'accepted')
                    ->selectRaw('COUNT(application_members.id)'),

                'menunggu' => DB::table('application_members')
                    ->join('applications', 'application_members.application_id', '=', 'applications.id')
                    ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = fields.id')
                    ->where('applications.status', 'pending')
                    ->selectRaw('COUNT(application_members.id)'),

                'ditolak' => DB::table('application_members')
                    ->join('applications', 'application_members.application_id', '=', 'applications.id')
                    ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = fields.id')
                    ->where('applications.status', 'rejected')
                    ->selectRaw('COUNT(application_members.id)'),
            ])
            ->orderBy('fields.name')
            ->get();

        //aktivitas terbaru (Super Admin)
        $activities = collect();

        if (Auth::user()->role === 'super_admin') {
            $activities = DB::table('audit_logs')
                ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
                ->select(
                    'audit_logs.*',
                    'users.name as user_name',
                    'users.role as user_role'
                )
                ->orderByDesc('audit_logs.created_at')
                ->limit(10)
                ->get();
        }

        return view('admin.dashboard', compact(
            'stats',
            'fields',
            'activities'
        ));
    }
}
