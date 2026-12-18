<?php

namespace App\Http\Requests;

use App\Enums\InquiryService;
use App\Enums\Locale;
use App\Models\LessonService;
use App\Models\Rental;
use App\Models\Tour;
use App\Services\PublicTours;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (in_array($this->input('planner'), ['1', 1], true)) {
            $other = $this->input('planner_other');
            $this->merge([
                'planner' => '1',
                'planner_other' => is_string($other) ? trim(strip_tags($other)) : $other,
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $planner = $this->input('planner') === '1';

        return [
            'request_id' => ['required', 'uuid'],
            'service' => ['required', Rule::in(InquiryService::values())],
            'name' => ['required', 'string', 'max:120'],
            'planner' => ['sometimes', Rule::in(['1'])],
            'planner_destination' => ['exclude_unless:planner,1', 'required', Rule::in(PublicTours::PLANNER_DESTINATIONS)],
            'planner_other' => ['exclude_unless:planner,1', 'exclude_unless:planner_destination,other', 'required', 'string', 'max:100'],
            'planner_duration' => ['exclude_unless:planner,1', 'required', Rule::in(PublicTours::PLANNER_DURATIONS)],
            'planner_interests' => ['exclude_unless:planner,1', 'sometimes', 'array', 'list', 'max:6'],
            'planner_interests.*' => ['distinct:strict', Rule::in(PublicTours::PLANNER_INTERESTS)],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:32', 'regex:/\A\+[1-9][0-9\s\-().]{6,25}\z/'],
            'tour_id' => ['nullable', 'integer', 'min:1'],
            'rental_id' => ['nullable', 'integer', 'min:1'],
            'start_date' => ['exclude_if:service,general', 'nullable', Rule::requiredIf(
                $planner || ($this->input('service') === InquiryService::Hire->value && filled($this->input('end_date'))),
            ), 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['exclude_unless:service,hire', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'party_size' => ['exclude_if:service,general', 'nullable', Rule::requiredIf($planner), 'integer', 'min:1', 'max:20'],
            'riding_format' => ['exclude_unless:service,tours', 'nullable', Rule::requiredIf($planner), Rule::in(['easy_rider', 'self_riding'])],
            'pickup' => ['exclude_unless:service,tours,hire', 'nullable', 'string', 'max:180'],
            'experience' => ['exclude_unless:service,lessons', 'nullable', Rule::in(['beginner', 'some_experience', 'confident'])],
            'message' => [$planner ? 'nullable' : 'required', 'string', 'max:1200'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $service = $this->input('service');
        $attributes = __('inquiry.attributes');
        if ($this->input('planner') === '1') {
            $attributes += [
                'planner_destination' => __('planner.destination'),
                'planner_other' => __('planner.other_destination'),
                'planner_duration' => __('planner.duration'),
                'planner_interests' => __('planner.interests_label'),
                'planner_interests.*' => __('planner.interests_label'),
            ];
        }

        return is_string($service) && in_array($service, InquiryService::values(), true) && $service !== InquiryService::General->value
            ? [...$attributes, ...__('inquiry.form.'.$service)]
            : $attributes;
    }

    protected function getRedirectUrl(): string
    {
        if ($this->input('planner') === '1') {
            return PublicTours::plannerUrl(Locale::from($this->route('locale')));
        }

        return parent::getRedirectUrl();
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $tourId = $this->input('tour_id');
                $rentalId = $this->input('rental_id');
                $service = $this->input('service');

                if ($this->input('planner') === '1' && ($service !== InquiryService::Tours->value || filled($tourId) || filled($rentalId))) {
                    $validator->errors()->add('service', __('inquiry.errors.service_mismatch'));

                    return;
                }

                if (filled($tourId) && filled($rentalId)) {
                    $validator->errors()->add('service', __('inquiry.errors.multiple_services'));

                    return;
                }

                if ($service === InquiryService::Lessons->value && ! LessonService::query()->published()->exists()) {
                    $validator->errors()->add('service', __('inquiry.errors.service_unavailable'));
                }

                if (filled($tourId) && ! $validator->errors()->has('tour_id')) {
                    if ($service !== InquiryService::Tours->value) {
                        $validator->errors()->add('tour_id', __('inquiry.errors.service_mismatch'));
                    } else {
                        $tour = Tour::query()->published()->find((int) $tourId);
                        if (! $tour) {
                            $validator->errors()->add('tour_id', __('inquiry.errors.service_unavailable'));
                        } elseif (match ($this->input('riding_format')) {
                            'easy_rider' => ! $tour->easy_rider,
                            'self_riding' => ! $tour->self_riding,
                            default => false,
                        }) {
                            $validator->errors()->add('riding_format', __('inquiry.errors.format_unavailable'));
                        }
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
