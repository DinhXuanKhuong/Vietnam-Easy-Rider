<?php

namespace App\Http\Controllers;

use App\Actions\SubmitInquiry;
use App\Enums\Locale;
use App\Http\Requests\StoreInquiryRequest;
use App\Services\PublicTours;
use Illuminate\Http\RedirectResponse;

class InquiryController
{
    public function __invoke(StoreInquiryRequest $request, SubmitInquiry $submitInquiry, string $locale): RedirectResponse
    {
        $language = Locale::from($locale);
        $contact = route('site.page', [
            'locale' => $locale,
            'page' => $language->contactPage(),
        ], absolute: false);

        $data = $request->validated();
        $inquiry = $submitInquiry->handle($language, $data);

        return redirect(($data['planner'] ?? null) === '1' ? PublicTours::plannerUrl($language) : $contact)
            ->with('inquiry_received', true)
            ->with('inquiry_reference', $inquiry->public_reference)
            ->header('Cache-Control', 'private, no-store');
    }
}
