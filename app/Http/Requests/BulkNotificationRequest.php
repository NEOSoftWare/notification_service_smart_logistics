<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Channel;
use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::enum(Channel::class)],
            'message' => ['required', 'string', 'max:2000'],
            'recipients' => ['required', 'array', 'min:1', 'max:10000'],
            'recipients.*' => ['required', 'string'],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
        ];
    }

    /**
     * Проверка формата получателей в зависимости от канала.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $channel = Channel::from($this->string('channel')->value());

            foreach ((array) $this->input('recipients', []) as $i => $recipient) {
                $valid = $channel === Channel::Email
                    ? filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false
                    : preg_match('/^\+?[1-9]\d{6,14}$/', (string) $recipient) === 1;

                if (! $valid) {
                    $validator->errors()->add(
                        "recipients.$i",
                        "Получатель «{$recipient}» не соответствует каналу {$channel->value}.",
                    );
                }
            }
        });
    }

    public function channelEnum(): Channel
    {
        return Channel::from($this->string('channel')->value());
    }

    public function priorityEnum(): Priority
    {
        return Priority::tryFrom((string) $this->input('priority')) ?? Priority::Marketing;
    }
}
