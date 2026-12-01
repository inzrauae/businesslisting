<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'contact');

        return view('admin.messages.index', [
            'tab' => $tab,
            'messages' => $tab === 'contact'
                ? ContactMessage::orderByRaw("status = 'new' desc")->latest()->paginate(25)->withQueryString()
                : Inquiry::with('listing')->latest()->paginate(25)->withQueryString(),
            'newCount' => ContactMessage::where('status', 'new')->count(),
        ]);
    }

    public function handled(ContactMessage $message): RedirectResponse
    {
        $message->update(['status' => $message->status === 'new' ? 'handled' : 'new']);

        return back()->with('ok', 'Message updated.');
    }
}
