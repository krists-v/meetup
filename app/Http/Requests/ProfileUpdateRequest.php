<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $section = $this->input('section');

        if (($section === null || $section === 'sports') && ! $this->has('favorite_sports')) {
            $this->merge(['favorite_sports' => []]);
        }

        if (is_array($this->input('sport_levels'))) {
            $levels = [];

            foreach ($this->input('sport_levels') as $sport => $level) {
                $levels[$sport] = $level === '' ? null : $level;
            }

            $this->merge(['sport_levels' => $levels]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $levels = $this->input('sport_levels', []);

            if (! is_array($levels)) {
                return;
            }

            foreach (array_keys($levels) as $sport) {
                if (! is_string($sport) || ! array_key_exists($sport, Event::SPORTS)) {
                    $validator->errors()->add('sport_levels', 'Pick a sport you play.');

                    break;
                }
            }
        });
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $name = ['name' => ['required', 'string', 'max:255']];
        $email = [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
        $profile = [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'bio' => ['nullable', 'string', 'max:280'],
            'city' => ['nullable', 'string', 'max:80'],
            'game_reminders' => ['sometimes', 'boolean'],
        ];
        $sports = [
            'favorite_sports' => ['array'],
            'favorite_sports.*' => ['in:'.implode(',', array_keys(Event::SPORTS))],
            'sport_levels' => ['sometimes', 'array'],
            'sport_levels.*' => ['nullable', Rule::in(array_keys(Event::LEVELS))],
        ];
        $section = ['section' => ['sometimes', 'in:profile,sports,account']];

        return match ($this->input('section')) {
            'profile' => $section + $name + $profile,
            'sports' => $section + $sports,
            'account' => $section + $email,
            default => $section + $name + $email + $profile + $sports,
        };
    }
}
