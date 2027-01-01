<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $projects = $request->user()
            ->projects()
            ->withSum('revenues', 'amount')
            ->get();

        return redirect()->to('/dashboard');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        if ($request->user()->projects()->count() >= config('limits.projects_per_user')) {
            throw ValidationException::withMessages([
                'name' => 'You have reached the maximum number of projects. Delete one to add another.',
            ]);
        }

        $project = $request->user()->projects()->create($validated);

        return redirect()->back();
    }

    public function update(Request $request, Project $project)
    {
        if ($project->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $project->update($validated);

        return redirect()->back();
    }

    public function destroy(Request $request, Project $project)
    {
        if ($project->user_id !== $request->user()->id) {
            abort(403);
        }

        // Card 7676: the model deletes the project's income entries first. All or nothing.
        DB::transaction(fn () => $project->delete());

        return redirect()->back();
    }
}
