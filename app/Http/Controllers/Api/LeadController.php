<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\LeadNotification;
use App\Models\Lead;
use App\Services\KeyCrm;
use App\Support\Utm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class LeadController extends Controller
{
    public function store(Request $request, KeyCrm $keyCrm): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'contact_method' => 'required|in:call,telegram,viber,whatsapp',
            'company' => 'nullable|string|max:255',
            'details' => 'nullable|string|max:2000',
            'source' => 'required|string|max:50',
            ...Utm::rules(),
        ]);
        $validated['utm'] = Utm::clean($validated['utm'] ?? null);

        $lead = Lead::create($validated);

        // Кожному адресату окремий лист і окремий try: збій на одній адресі
        // не повинен залишити без сповіщення решту.
        $recipients = array_unique(array_filter([
            config('mail.admin_email'),
            ...config('mail.lead_copy_emails', []),
        ]));

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient)->send(new LeadNotification($lead));
            } catch (\Throwable $e) {
                Log::error("Lead mail to {$recipient} failed: ".$e->getMessage());
            }
        }

        $keyCrm->pushLead($lead);

        return response()->json(['success' => true, 'id' => $lead->id], 201);
    }
}
