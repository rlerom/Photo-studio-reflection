<?php

declare(strict_types=1);

function string_field(array $data, string $key): string
{
    $value = $data[$key] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
}

function text_length(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

/**
 * @return array{0: array<string,string>, 1: array<string,string>}
 */
function validate_application(array $data): array
{
    $errors = [];

    $name = string_field($data, 'name');
    if ($name === '') {
        $errors['name'] = 'Введите имя';
    } elseif (text_length($name) < 2) {
        $errors['name'] = 'Минимум 2 символа';
    } elseif (text_length($name) > 100) {
        $errors['name'] = 'Максимум 100 символов';
    }

    $phone = string_field($data, 'phone');
    if ($phone === '') {
        $errors['phone'] = 'Введите номер телефона';
    } elseif (!preg_match('/^\+?[\d\s()\-]{10,18}$/u', $phone)) {
            $errors['phone'] = 'Формат: +7 900 123-45-67';
    } else {
        $digitCount = preg_match_all('/\d/u', $phone);
        if ($digitCount < 10) {
            $errors['phone'] = 'В номере должно быть минимум 10 цифр';
        }
    }

    $email = string_field($data, 'email');
    if ($email === '') {
        $errors['email'] = 'Введите email';
    } elseif (text_length($email) > 255) {
        $errors['email'] = 'Максимум 255 символов';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Введите email в формате name@example.com';
    }

    $shootType = string_field($data, 'shootType');
    if ($shootType === '') {
        $errors['shootType'] = 'Выберите один из вариантов';
    }

    $shootDate = string_field($data, 'shootDate');
    if ($shootDate === '') {
        $errors['shootDate'] = 'Выберите дату';
    } else {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $shootDate);
        $today = new DateTimeImmutable('today');

        if ($date === false || $date->format('Y-m-d') !== $shootDate) {
            $errors['shootDate'] = 'Некорректная дата';
        } elseif ($date < $today->modify('-1 day')) {
            $errors['shootDate'] = 'Дата не может быть в прошлом';
        } elseif ($date > $today->modify('+90 days')) {
            // правило только для сервера: клиент про горизонт не знает
            $errors['shootDate'] = 'Запись открыта не более чем на 90 дней вперёд';
        }
    }

    $question = string_field($data, 'question');
    if (text_length($question) > 1000) {
        $errors['question'] = 'Максимум 1000 символов';
    }

    return [$errors, [
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'shootType' => $shootType,
        'shootDate' => $shootDate,
        'question' => $question,
    ]];
}