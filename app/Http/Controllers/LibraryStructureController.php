<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryStructureController extends Controller
{
    public function storeBranch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:branches,name'],
            'code' => ['required', 'string', 'max:255', 'unique:branches,code'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = Branch::create($data);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'branch.created',
            'subject_type' => Branch::class,
            'subject_id' => $branch->id,
            'metadata' => ['name' => $branch->name, 'code' => $branch->code],
        ]);

        return back()->with('success', 'Branch created successfully.');
    }

    public function updateBranch(Request $request, Branch $branch): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('branches', 'name')->ignore($branch->id)],
            'code' => ['required', 'string', 'max:255', Rule::unique('branches', 'code')->ignore($branch->id)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $branch->update($data);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'branch.updated',
            'subject_type' => Branch::class,
            'subject_id' => $branch->id,
            'metadata' => ['name' => $branch->name, 'code' => $branch->code],
        ]);

        return back()->with('success', 'Branch updated successfully.');
    }

    public function destroyBranch(Branch $branch): RedirectResponse
    {
        if (BookCopy::where('branch_id', $branch->id)->exists()) {
            return back()->with('error', 'This branch has book copies and cannot be deleted.');
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'branch.deleted',
            'subject_type' => Branch::class,
            'subject_id' => $branch->id,
            'metadata' => ['name' => $branch->name, 'code' => $branch->code],
        ]);
        $branch->delete();

        return back()->with('success', 'Branch deleted successfully.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'ddc_code' => ['nullable', 'string', 'max:255', 'unique:categories,ddc_code'],
        ]);

        $category = Category::create($data);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'category.created',
            'subject_type' => Category::class,
            'subject_id' => $category->id,
            'metadata' => ['name' => $category->name, 'ddc_code' => $category->ddc_code],
        ]);

        return back()->with('success', 'Category created successfully.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
            'ddc_code' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'ddc_code')->ignore($category->id)],
        ]);

        $category->update($data);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'category.updated',
            'subject_type' => Category::class,
            'subject_id' => $category->id,
            'metadata' => ['name' => $category->name, 'ddc_code' => $category->ddc_code],
        ]);

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if (Book::where('category_id', $category->id)->exists()) {
            return back()->with('error', 'This category has books and cannot be deleted.');
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'category.deleted',
            'subject_type' => Category::class,
            'subject_id' => $category->id,
            'metadata' => ['name' => $category->name, 'ddc_code' => $category->ddc_code],
        ]);
        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }
}
