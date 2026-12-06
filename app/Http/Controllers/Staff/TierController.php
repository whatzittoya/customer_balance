<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ClientTier;
use App\Support\Money;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Store admin: membership tiers by spend (Bronze / Silver / Gold ...). */
class TierController extends Controller
{
    public function index()
    {
        $client = Store::get();

        return view('staff.tiers', ['tiers' => $client->tiers()->get(), 'theme' => $client->theme()]);
    }

    public function store(Request $request)
    {
        ClientTier::create($this->validated($request, null) + ['client_id' => Store::get()->id]);

        return redirect()->route('staff.tiers')->with('ok', 'Tier added.');
    }

    public function update(Request $request, int $tier)
    {
        $t = $this->find($tier);
        $t->update($this->validated($request, $t));

        return redirect()->route('staff.tiers')->with('ok', 'Tier "' . $t->name . '" saved.');
    }

    public function destroy(int $tier)
    {
        $t = $this->find($tier);
        $t->delete();

        return redirect()->route('staff.tiers')->with('ok', 'Tier "' . $t->name . '" removed.');
    }

    private function find(int $id): ClientTier
    {
        return ClientTier::where('client_id', Store::get()->id)->findOrFail($id);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?ClientTier $existing): array
    {
        $min = (new Money())->parse((string) $request->input('min_spend', ''));
        $request->merge(['min_spend' => $min]);
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:40'],
            'min_spend' => [
                'required', 'numeric', 'min:0',
                Rule::unique('client_tiers', 'min_spend')->where('client_id', Store::get()->id)->ignore($existing?->id),
            ],
            'color'     => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'benefits'  => ['nullable', 'string', 'max:2000'],
        ], ['min_spend.unique' => 'Another tier already starts at this amount.']);

        return $data;
    }
}
