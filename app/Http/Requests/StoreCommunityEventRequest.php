<?php

namespace App\Http\Requests;

use App\Models\CommunityEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommunityEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CommunityEvent::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $url = trim((string) $this->input('url', ''));
        $price = trim((string) $this->input('price', ''));
        $location = trim((string) $this->input('location', ''));

        $this->merge([
            'url' => $url === '' ? null : $url,
            'price' => $price === '' ? null : $price,
            'location' => $location === '' ? null : $location,
            'venue_id' => $this->input('venue_id') === '' ? null : $this->input('venue_id'),
            'ends_at' => $this->input('ends_at') === '' ? null : $this->input('ends_at'),
            'latitude' => $this->input('latitude') === '' ? null : $this->input('latitude'),
            'longitude' => $this->input('longitude') === '' ? null : $this->input('longitude'),
            'description' => trim((string) $this->input('description', '')) === '' ? null : trim((string) $this->input('description')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:'.implode(',', array_keys(CommunityEvent::TYPES))],
            'sport' => ['required', 'in:'.implode(',', array_keys(CommunityEvent::sports()))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'string', 'max:40'],
            'url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\//i'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Add a name for the event.',
            'starts_at.required' => 'Add when it starts.',
            'ends_at.after_or_equal' => 'The end has to be after the start.',
            'url.regex' => 'The link has to start with http:// or https://.',
            'cover.image' => 'The cover has to be a photo.',
            'cover.max' => 'That photo is too big. Use one under 4 MB.',
        ];
    }
}
