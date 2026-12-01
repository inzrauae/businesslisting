<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\Notifier;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public function store(Request $request, Notifier $notifier): JsonResponse
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);
        $v = $request->validate([
            'name' => 'required|string|max:80',
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'topic' => ['required', Rule::in(array_keys(ContactMessage::TOPICS))],
            'adId' => 'nullable|string|max:16',
            'msg' => 'required|string|min:10|max:2000',
            'website' => 'prohibited', // honeypot: real people never fill this hidden field
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.']);

        $m = ContactMessage::create([
            'topic' => $v['topic'], 'name' => $v['name'], 'phone' => $v['phone'],
            'listing_ref' => $v['adId'] ?? null, 'message' => $v['msg'], 'ip' => $request->ip(),
        ]);

        $notifier->toAdmins("New message: {$m->topicLabel()}", array_values(array_filter([
            "From {$v['name']}, {$v['phone']}",
            $m->listing_ref ? "About ad {$m->listing_ref}" : null,
            $v['msg'],
        ])), route('admin.messages.index'));

        return response()->json(['ok' => true, 'message' => "Thanks {$v['name']}, we got your message and will contact you soon."]);
    }
}
