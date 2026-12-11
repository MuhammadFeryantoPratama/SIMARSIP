<?php

namespace App\Http\Controllers;

use App\Models\ArchiveActivity;
use App\Models\Category;
use App\Models\DataArsip;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('start'), 'after_or_equal:start')],
        ], [
            'start.date_format' => 'Tanggal awal tidak valid.',
            'end.date_format' => 'Tanggal akhir tidak valid.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh mendahului tanggal awal.',
        ]);

        $activities = ArchiveActivity::query()->latest()->latest('id');
        if ($request->filled('start')) {
            $activities->where('created_at', '>=', $request->date('start')->startOfDay());
        }
        if ($request->filled('end')) {
            $activities->where('created_at', '<', $request->date('end')->startOfDay()->addDay());
        }

        return view('activities', [
            'activities' => $activities->paginate(15)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'pendingArchiveCount' => DataArsip::query()->where('status', 'menunggu')->count(),
        ]);
    }
}
