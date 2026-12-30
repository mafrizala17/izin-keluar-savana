<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDivisionRequest;
use App\Http\Requests\Admin\UpdateDivisionRequest;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class DivisionController extends Controller
{
    /**
     * Display the divisions list or return DataTables JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = Division::query()
                ->with('head:id,name,kode_karyawan')
                ->withCount('users');

            return DataTables::eloquent($query)
                ->addColumn('head_name', fn (Division $division): string => $division->head?->name ?? '-')
                ->addColumn('status_label', fn (Division $division): string => $division->is_active ? 'Aktif' : 'Nonaktif')
                ->addColumn('edit_url', fn (Division $division): string => route('admin.divisions.edit', $division))
                ->addColumn('toggle_url', fn (Division $division): string => route('admin.divisions.toggle-active', $division))
                ->toJson();
        }

        $heads = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'kode_karyawan']);

        return view('admin.divisions.index', compact('heads'));
    }

    /**
     * Show the form for creating a new division.
     */
    public function create(): View
    {
        $heads = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'kode_karyawan']);

        return view('admin.divisions.create', compact('heads'));
    }

    /**
     * Store a newly created division in storage.
     */
    public function store(StoreDivisionRequest $request): RedirectResponse
    {
        Division::query()->create([
            'nama' => $request->validated('nama'),
            'head_id' => $request->validated('head_id'),
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.divisions.index')
            ->with('status', 'Divisi berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified division.
     */
    public function edit(Division $division): View
    {
        $heads = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'kode_karyawan']);

        return view('admin.divisions.edit', compact('division', 'heads'));
    }

    /**
     * Update the specified division in storage.
     */
    public function update(UpdateDivisionRequest $request, Division $division): RedirectResponse
    {
        $division->update([
            'nama' => $request->validated('nama'),
            'head_id' => $request->validated('head_id'),
            'is_active' => $request->boolean('is_active', $division->is_active),
        ]);

        return redirect()
            ->route('admin.divisions.index')
            ->with('status', 'Data divisi berhasil diperbarui.');
    }

    /**
     * Toggle the active status of the specified division.
     */
    public function toggleActive(Division $division): RedirectResponse
    {
        $division->update([
            'is_active' => ! $division->is_active,
        ]);

        $message = $division->is_active
            ? 'Divisi berhasil diaktifkan kembali.'
            : 'Divisi berhasil dinonaktifkan.';

        return redirect()
            ->route('admin.divisions.index')
            ->with('status', $message);
    }
}
