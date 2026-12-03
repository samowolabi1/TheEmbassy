<?php

namespace App\Http\Controllers;

use App\Models\ChurchNeed;
use App\Models\ChurchNeedPledge;
use App\Services\Finance\ChurchNeeds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Someone offers to provide a church need's item themselves, from the Give page.
 */
class ChurchNeedController extends Controller
{
    public function provide(Request $request, ChurchNeed $need, ChurchNeeds $messages): RedirectResponse
    {
        abort_unless($need->status === 'open' && $need->accepts_items, 404);
        $data = $request->validateWithBag('provide', [
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], ['phone.required' => 'Add a phone number so the church can arrange it with you.']);

        // A hidden box people never see: anything typed in it came from a bot, so it's quietly dropped.
        if (! $request->filled('website')) {
            $pledge = ChurchNeedPledge::create([...$data, 'quantity' => $data['quantity'] ?? 1, 'church_need_id' => $need->id, 'user_id' => $request->user()?->id]);
            $messages->offered($pledge->load('need'));
        }

        return redirect()->to(route('give').'#church-needs')->with('status', 'Thank you! The church office will be in touch to arrange it.');
    }
}
