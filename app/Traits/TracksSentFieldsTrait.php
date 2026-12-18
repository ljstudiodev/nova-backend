<?php

namespace App\Traits;

trait TracksSentFieldsTrait
{
    public function has(string $field): bool
    {
        return in_array($field, $this->sent, true);
    }

    /** toArray() restrito às chaves que vieram na request. */
    public function toUpdateArray(): array
    {
        return array_intersect_key($this->toArray(), array_flip($this->sent));
    }
}
