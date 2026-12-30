<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Revenue;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RevenueController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'bail|required|integer|exists:projects,id',
            'amount' => 'required|numeric|min:0|max:9999999999.99',
        ]);

        $project = Project::findOrFail($validated['project_id']);

        if ($project->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($request->user()->revenues()->count() >= config('limits.revenues_per_user')) {
            throw ValidationException::withMessages([
                'amount' => 'You have reached the maximum number of income entries. Delete one to add another.',
            ]);
        }

        $revenue = $request->user()->revenues()->create([
            'project_id' => $validated['project_id'],
            'amount' => $validated['amount'],
        ]);

        return redirect()->to('/dashboard');
    }

    public function update(Request $request, Revenue $revenue)
    {
        // Ensure the revenue belongs to the authenticated user
        if ($revenue->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0|max:9999999999.99',
        ]);

        $revenue->update($validated);

        return redirect()->back();
    }

    public function destroy(Request $request, Revenue $revenue)
    {
        // Ensure the revenue belongs to the authenticated user
        if ($revenue->user_id !== $request->user()->id) {
            abort(403);
        }

        $revenue->delete();

        return redirect()->back();
    }
}
