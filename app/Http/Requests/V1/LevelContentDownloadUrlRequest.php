<?php

declare(strict_types=1);

namespace App\Http\Requests\V1;

use App\Enums\MediaUrlPurpose;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Which figures the student can get is checked by the controller, against their levels.
 */
class LevelContentDownloadUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'purpose' => ['nullable', Rule::enum(MediaUrlPurpose::class)],
        ];
    }

    /**
     * Saving the video on the phone is the main action, so it is what a request without
     * a purpose gets.
     */
    public function purpose(): MediaUrlPurpose
    {
        return $this->enum('purpose', MediaUrlPurpose::class) ?? MediaUrlPurpose::Download;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'purpose' => 'uso',
        ];
    }
}
