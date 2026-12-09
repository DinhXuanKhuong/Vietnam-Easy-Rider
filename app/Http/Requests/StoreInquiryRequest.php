<?php

namespace App\Http\Requests;

use App\Enums\InquiryService;
use App\Models\Rental;
use App\Models\Tour;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'service' => ['required', Rule::in(InquiryService::values())],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:32', 'regex:/\A\+[1-9][0-9\s\-().]{6,25}\z/'],
            'tour_id' => ['nullable', 'integer', 'min:1'],
            'rental_id' => ['nullable', 'integer', 'min:1'],
            'start_date' => ['nullable', 'required_with:end_date', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:20'],
            'message' => ['required', 'string', 'max:1200'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return __('inquiry.attributes');
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $tourId = $this->input('tour_id');
                $rentalId = $this->input('rental_id');
                $service = $this->input('service');

                if (filled($tourId) && filled($rentalId)) {
                    $validator->errors()->add('service', __('inquiry.errors.multiple_services'));

                    return;
                }

                if (filled($tourId) && ! $validator->errors()->has('tour_id')) {
                    if ($service !== InquiryService::Tours->value) {
                        $validator->errors()->add('tour_id', __('inquiry.errors.service_mismatch'));
                    } elseif (! Tour::query()->published()->whereKey((int) $tourId)->exists()) {
                        $validator->errors()->add('tour_id', __('inquiry.errors.service_unavailable'));
                    }
                }

                if (filled($rentalId) && ! $validator->errors()->has('rental_id')) {
                    if ($service !== InquiryService::Hire->value) {
                        $validator->errors()->add('rental_id', __('inquiry.errors.service_mismatch'));
                    } elseif (! Rental::query()->published()->whereKey((int) $rentalId)->exists()) {
                        $validator->errors()->add('rental_id', __('inquiry.errors.service_unavailable'));
                    }
                }
            },
        ];
    }
}
