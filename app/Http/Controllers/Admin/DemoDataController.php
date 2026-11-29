<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DemoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Clearing the demo data (and, if wanted, the starter examples) before the church puts in its own.
 */
class DemoDataController extends Controller
{
    public function show(DemoData $demo): View
    {
        return view('admin.demo-data', ['summary' => $demo->summary()]);
    }

    public function clear(Request $request, DemoData $demo): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'in:CLEAR']], [
            'confirm.required' => 'Type CLEAR to confirm.',
            'confirm.in' => 'Type CLEAR, in capitals, to confirm.',
        ]);

        $removed = $demo->clear($request->user(), $request->boolean('starter'));

        return redirect()->route('admin.demo-data')->with('status', $removed ? "Done. The demo data is gone ({$removed} records). You can start adding your own." : 'There was nothing to clear.');
    }
}
