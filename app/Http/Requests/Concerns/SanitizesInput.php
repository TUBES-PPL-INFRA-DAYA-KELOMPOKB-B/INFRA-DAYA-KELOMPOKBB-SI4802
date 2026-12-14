<?php

namespace App\Http\Requests\Concerns;

trait SanitizesInput
{
    /**
     * Bersihkan input teks dari tag <script>, <style>, dan HTML berbahaya (NFR-02).
     */
    protected function sanitizeText(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $cleaned = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value) ?? '';

        return trim(strip_tags($cleaned));
    }

    /**
     * Sanitasi daftar field pada request sebelum validasi dijalankan.
     *
     * @param  array<int, string>  $fields
     */
    protected function sanitizeFields(array $fields, bool $onlyIfPresent = false): void
    {
        $sanitized = [];

        foreach ($fields as $field) {
            if ($onlyIfPresent && ! $this->has($field)) {
                continue;
            }

            $sanitized[$field] = $this->sanitizeText((string) $this->input($field, ''));
        }

        if ($sanitized !== []) {
            $this->merge($sanitized);
        }
    }
}

