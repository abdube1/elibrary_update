<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()->orderBy('group_name')->orderBy('name')->get();

        return view('departments.index', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:departments,name'],
            'group_name' => ['required', 'string', 'max:100'],
        ]);

        $department = Department::create($data);
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'department.created',
            'subject_type' => Department::class,
            'subject_id' => $department->id,
            'metadata' => ['name' => $department->name, 'group_name' => $department->group_name],
        ]);

        return back()->with('success', 'Department created.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('departments', 'name')->ignore($department->id)],
            'group_name' => ['required', 'string', 'max:100'],
        ]);

        $department->update($data);
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'department.updated',
            'subject_type' => Department::class,
            'subject_id' => $department->id,
            'metadata' => ['name' => $department->name, 'group_name' => $department->group_name],
        ]);

        return back()->with('success', 'Department updated.');
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        if (User::where('department', $department->name)->exists()) {
            return back()->with('error', 'This department is assigned to users. Reassign them before deleting it.');
        }

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'department.deleted',
            'subject_type' => Department::class,
            'subject_id' => $department->id,
            'metadata' => ['name' => $department->name],
        ]);
        $department->delete();

        return back()->with('success', 'Department deleted.');
    }
}
