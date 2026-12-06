<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ClientAnnouncement;
use App\Support\Store;
use Illuminate\Http\Request;

/** Store admin: "Info" messages shown in every member's notifications. */
class AnnouncementController extends Controller
{
    public function index()
    {
        return view('staff.announcements', [
            'items' => ClientAnnouncement::where('client_id', Store::get()->id)->latest()->limit(200)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body'  => ['nullable', 'string', 'max:2000'],
        ]);
        ClientAnnouncement::create($data + [
            'client_id' => Store::get()->id, 'customer_code' => null,
            'created_by_employee_id' => $request->attributes->get('staff')['id'] ?? null,
        ]);

        return redirect()->route('staff.announcements')->with('ok', 'Sent to every member.');
    }

    public function destroy(int $announcement)
    {
        ClientAnnouncement::where('client_id', Store::get()->id)->findOrFail($announcement)->delete();

        return back()->with('ok', 'Message deleted.');
    }
}
