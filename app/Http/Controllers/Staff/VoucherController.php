<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Pos\PosCustomers;
use App\Support\Images;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Store admin: vouchers with an image, for everyone or for chosen customers. */
class VoucherController extends Controller
{
    public function index()
    {
        return view('staff.vouchers', [
            'vouchers' => Voucher::where('client_id', Store::get()->id)
                ->withCount(['redemptions', 'targets'])->orderByDesc('id')->get(),
        ]);
    }

    public function create()
    {
        return view('staff.voucher_form', ['voucher' => new Voucher(['active' => true, 'audience' => 'all']), 'selected' => [], 'customers' => $this->customers()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $voucher = new Voucher($data + ['client_id' => Store::get()->id, 'created_by_employee_id' => $request->attributes->get('staff')['id'] ?? null]);
        $this->saveImage($request, $voucher);
        DB::transaction(function () use ($voucher, $request) {
            $voucher->save();
            $this->syncTargets($voucher, $request);
        });

        return redirect()->route('staff.vouchers')->with('ok', 'Voucher "' . $voucher->title . '" created.');
    }

    public function edit(int $voucher)
    {
        $v = $this->find($voucher);

        return view('staff.voucher_form', [
            'voucher' => $v, 'selected' => $v->targets()->pluck('customer_code')->all(), 'customers' => $this->customers(),
        ]);
    }

    public function update(Request $request, int $voucher)
    {
        $v = $this->find($voucher);
        $v->fill($this->validated($request));
        if ($request->boolean('remove_image')) {
            Images::delete($v->image_path, 'vouchers');
            $v->image_path = null;
        }
        $this->saveImage($request, $v);
        DB::transaction(function () use ($v, $request) {
            $v->save();
            $this->syncTargets($v, $request);
        });

        return redirect()->route('staff.vouchers')->with('ok', 'Voucher "' . $v->title . '" saved.');
    }

    public function destroy(int $voucher)
    {
        $v = $this->find($voucher);
        Images::delete($v->image_path, 'vouchers');
        $v->delete();

        return redirect()->route('staff.vouchers')->with('ok', 'Voucher "' . $v->title . '" deleted.');
    }

    private function find(int $id): Voucher
    {
        return Voucher::where('client_id', Store::get()->id)->findOrFail($id);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'terms'       => ['nullable', 'string', 'max:4000'],
            'valid_from'  => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'audience'    => ['required', 'in:all,selected'],
            'codes'       => ['array', 'required_if:audience,selected'],
            'codes.*'     => ['string', 'max:191'],
            'image'       => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:' . (int) config('pointmember.upload_max_kb')],
        ], [
            'codes.required_if' => 'Pick at least one customer, or make the voucher for everyone.',
        ]);

        return [
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'terms' => $data['terms'] ?? null,
            'valid_from' => $data['valid_from'] ?? null, 'valid_until' => $data['valid_until'] ?? null,
            'audience' => $data['audience'], 'active' => $request->boolean('active'),
        ];
    }

    private function saveImage(Request $request, Voucher $v): void
    {
        if (!$request->hasFile('image')) {
            return;
        }
        try {
            $new = Images::store($request->file('image'), 'vouchers', Store::get()->slug);
        } catch (RuntimeException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages(['image' => $e->getMessage()]);
        }
        Images::delete($v->image_path, 'vouchers');
        $v->image_path = $new;
    }

    private function syncTargets(Voucher $v, Request $request): void
    {
        $v->targets()->delete();
        if ($v->audience !== 'selected') {
            return;
        }
        // Only member codes that exist in this store's POS.
        $valid = array_flip(array_map(fn ($r) => (string) $r['code'], $this->customers()));
        $codes = array_values(array_unique(array_filter(
            array_map('strval', (array) $request->input('codes', [])),
            fn ($c) => isset($valid[$c])
        )));
        foreach ($codes as $code) {
            $v->targets()->create(['customer_code' => $code]);
        }
    }

    /** @return array<int,array<string,mixed>> active customers that have a member code */
    private function customers(): array
    {
        return array_values(array_filter(
            (new PosCustomers())->activeList('', 1, null)['rows'],
            fn ($r) => trim((string) $r['code']) !== ''
        ));
    }
}
