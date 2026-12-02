<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Inspect a naive wall-clock value without guessing an offset around DST changes. */
class LegacyTimestampInspector
{
    public function __construct(private readonly DateTimeZone $timezone)
    {
    }

    /** @return array{status: string, utc: ?string} */
    public function inspect(string $value): array
    {
        $naive = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        if (! $naive || $naive->format('Y-m-d H:i:s') !== $value) {
            return ['status' => 'invalid', 'utc' => null];
        }
        $timestamp = $naive->getTimestamp();
        $transitions = $this->timezone->getTransitions($timestamp - 172800, $timestamp + 172800);
        if ($transitions === false) {
            throw new InvalidArgumentException('A named timezone with transition data is required.');
        }
        $offsets = array_unique(array_column($transitions, 'offset'));
        $matches = [];
        foreach ($offsets as $offset) {
            $candidate = (new DateTimeImmutable('@'.($timestamp - $offset)))->setTimezone($this->timezone);
            if ($candidate->format('Y-m-d H:i:s') === $value) {
                $matches[$candidate->getTimestamp()] = true;
            }
        }
        if (count($matches) !== 1) {
            return ['status' => count($matches) === 0 ? 'nonexistent' : 'ambiguous', 'utc' => null];
        }
        $utc = (new DateTimeImmutable('@'.array_key_first($matches)))->setTimezone(new DateTimeZone('UTC'));
        return ['status' => 'convertible', 'utc' => $utc->format('Y-m-d H:i:s')];
    }
}
