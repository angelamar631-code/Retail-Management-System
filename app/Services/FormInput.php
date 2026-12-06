<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class FormInput
{
    public static function text(mixed $value, string $label, int $maxLength, bool $required = true): ?string
    {
        if ($value === null && !$required) {
            return null;
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' must be text.');
        }
        $value = trim($value);
        if ($value === '') {
            if ($required) {
                throw new InvalidArgumentException($label . ' is required.');
            }
            return null;
        }
        if (mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException($label . ' must be ' . $maxLength . ' characters or fewer.');
        }
        return $value;
    }

    public static function integer(mixed $value, string $label, bool $allowZero = false): int
    {
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException($label . ' must be a whole number.');
        }
        $value = (string) $value;
        if (!preg_match('/^(0|[1-9][0-9]*)$/D', $value) || (!$allowZero && $value === '0')) {
            throw new InvalidArgumentException($label . ($allowZero ? ' must be zero or a positive whole number.' : ' must be a positive whole number.'));
        }
        $max = (string) PHP_INT_MAX;
        if (strlen($value) > strlen($max) || (strlen($value) === strlen($max) && strcmp($value, $max) > 0)) {
            throw new InvalidArgumentException($label . ' is too large.');
        }
        return (int) $value;
    }

    public static function money(mixed $value, string $label, bool $allowEmpty = false): ?string
    {
        if ($value === null && $allowEmpty) {
            return null;
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException($label . ' must be a nonnegative amount.');
        }
        $value = trim((string) $value);
        if ($value === '' && $allowEmpty) {
            return null;
        }
        if (!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D', $value, $matches)) {
            throw new InvalidArgumentException($label . ' must be a nonnegative amount with up to two decimal places.');
        }
        $fraction = $matches[2] ?? '';
        return $matches[1] . '.' . str_pad($fraction, 2, '0');
    }

    public static function date(mixed $value, string $label): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' must be a valid date.');
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException($label . ' must be a valid date.');
        }
        return $value;
    }
}
