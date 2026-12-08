<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

class InquiryController
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        App::setLocale($locale);

        $contact = route('site.page', [
            'locale' => $locale,
            'page' => $locale === 'vi' ? 'lien-he' : 'contact',
        ], absolute: false);

        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'service' => ['required', Rule::in(['tours', 'hire', 'lessons'])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:1200'],
            'consent' => ['accepted'],
        ], attributes: __('inquiry.attributes'));

        Inquiry::query()->firstOrCreate(
            ['request_id' => $data['request_id']],
            [
                'locale' => $locale,
                'service' => $data['service'],
                'name' => $data['name'],
                'email' => $data['email'],
                'message' => $data['message'],
                'consented_at' => now(),
            ],
        );

        return redirect($contact)->with('inquiry_received', true);
    }
}
