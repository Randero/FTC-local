<?php

namespace App\Models;

/** One test the laboratory can perform, with how its result is entered and what counts as normal. */
class LabTest extends ClinicModel
{
    protected $casts = ['ref_low' => 'float', 'ref_high' => 'float', 'is_active' => 'boolean'];

    /** @return list<string> the allowed answers of a "choice" test */
    public function optionList(): array
    {
        return collect(explode(',', (string) $this->options))->map(fn ($o) => trim($o))->filter()->values()->all();
    }

    /** Human-readable reference: "70 - 140 mg/dL", "Negative", or nothing. */
    public function referenceLabel(): string
    {
        if ($this->result_type === 'numeric' && ($this->ref_low !== null || $this->ref_high !== null)) {
            $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
            $range = $this->ref_low !== null && $this->ref_high !== null
                ? $fmt($this->ref_low).' - '.$fmt($this->ref_high)
                : ($this->ref_low !== null ? '≥ '.$fmt($this->ref_low) : '≤ '.$fmt($this->ref_high));

            return trim($range.' '.$this->unit);
        }

        return (string) $this->ref_text;
    }

    /**
     * Turn what the technician typed into [numeric value, flag].
     * Numbers are compared with the reference range; choice answers with the normal answer; free text is never flagged automatically.
     *
     * @return array{0: ?float, 1: ?string}
     */
    public function interpret(?string $value): array
    {
        $value = trim((string) $value);
        if ($value === '') {
            return [null, null];
        }

        if ($this->result_type === 'numeric') {
            $n = (float) str_replace(',', '.', $value);
            $flag = $this->ref_low !== null && $n < $this->ref_low ? 'low' : ($this->ref_high !== null && $n > $this->ref_high ? 'high' : 'normal');

            return [$n, $flag];
        }

        if ($this->result_type === 'choice' && filled($this->ref_text)) {
            return [null, strcasecmp($value, (string) $this->ref_text) === 0 ? 'normal' : 'abnormal'];
        }

        return [null, null];
    }
}
