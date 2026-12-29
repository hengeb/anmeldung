<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

use Anmeldung\Http\Request;

/** Everything the family tells us. The single place that knows the fields of the booking form and their rules. */
final readonly class BookingData
{
    /** Form field => maximum length. Labels are translated as "field.<name>". All fields are required. */
    public const array FIELDS = [
        'guardian_name' => 200,
        'phone' => 50,
        'child_names' => 200,
    ];

    public function __construct(
        public string $guardianName,
        public string $phone,
        public string $childNames,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        // Control characters would allow header injection in mails and break the CSV export.
        $clean = static fn (string $key): string
            => trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', $request->str($key)));

        return new self($clean('guardian_name'), $clean('phone'), $clean('child_names'));
    }

    /** @return array<string, string> by form field */
    public function toArray(): array
    {
        return [
            'guardian_name' => $this->guardianName,
            'phone' => $this->phone,
            'child_names' => $this->childNames,
        ];
    }

    /** @return array<string, string> form field => translation key of the error */
    public function errors(): array
    {
        $errors = [];
        foreach ($this->toArray() as $field => $value) {
            if ($value === '') {
                $errors[$field] = 'error.required';
            } elseif (mb_strlen($value) > self::FIELDS[$field]) {
                $errors[$field] = 'error.too_long';
            }
        }
        if (!isset($errors['phone']) && preg_match('/^[+(]?[0-9][0-9 ()\/.\-]{4,}$/', $this->phone) !== 1) {
            $errors['phone'] = 'error.phone';
        }

        return $errors;
    }
}
