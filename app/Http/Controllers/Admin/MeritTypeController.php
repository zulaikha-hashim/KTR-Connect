<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MeritType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MeritTypeController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/MeritManagement', [
            'meritTypes' => MeritType::orderBy('points', 'desc')->orderBy('created_at', 'desc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'badge_color' => 'required|in:red,blue',
            'points' => 'required|integer|min:1',
        ]);

        // Auto-generate a unique code if not provided by the form
        if (empty($validated['code'])) {
            $prefix = $validated['badge_color'] === 'red' ? 'MRT-RED' : 'MRT-BLUE';
            $validated['code'] = $prefix . '-' . strtoupper(\Illuminate\Support\Str::random(4));
        } else {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        \App\Models\MeritType::create($validated);

        return redirect()->back();
    }

    public function update(Request $request, \App\Models\MeritType $meritType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'badge_color' => 'required|in:red,blue',
            'points' => 'required|integer|min:1',
        ]);

        // Keep the existing code if none was sent
        if (!empty($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        } else {
            unset($validated['code']);
        }

        $meritType->update($validated);

        return redirect()->back();
    }
}