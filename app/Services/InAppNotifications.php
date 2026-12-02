<?php

namespace App\Services;

use App\Models\UserNotification;
use InvalidArgumentException;

class InAppNotifications
{
    public const MESSAGES = [
        'clinical_consent_requested' => 'یک درخواست برای بررسی شما ثبت شده است.',
        'clinical_consent_updated' => 'وضعیت یک درخواست به‌روزرسانی شد.',
        'profile_review_requested' => 'یک درخواست تغییر پروفایل در انتظار بررسی است.',
        'profile_review_updated' => 'نتیجهٔ بررسی پروفایل شما ثبت شد.',
        'hold_expired' => 'مهلت یک رزرو موقت به پایان رسید.',
        'appointment_reminder' => 'زمان نوبت شما نزدیک است.',
        'appointment_change_updated' => 'وضعیت درخواست نوبت شما به‌روزرسانی شد.',
        'appointment_change_requested' => 'یک درخواست تغییر نوبت نیاز به بررسی دارد.',
        'referral_consent_requested' => 'درخواستی برای بررسی شما ثبت شده است.',
        'referral_received' => 'یک ارجاع در انتظار بررسی شماست.',
        'assessment_requested' => 'یک فرم برای بررسی شما در دسترس است.',
        'assessment_updated' => 'وضعیت یک فرم به‌روزرسانی شد.',
        'meeting_updated' => 'یک به‌روزرسانی دربارهٔ جلسهٔ شما ثبت شده است.',
        'referral_updated' => 'وضعیت یک درخواست ارجاع به‌روزرسانی شد.',
    ];

    public static function send(int $userId, string $type): void
    {
        if (! array_key_exists($type, self::MESSAGES)) {
            throw new InvalidArgumentException('Unknown notification type.');
        }
        UserNotification::create(['user_id' => $userId, 'type' => $type]);
    }
    public static function sendOnce(int $userId, string $type, string $key): void
    {
        if (! array_key_exists($type, self::MESSAGES)) {
            throw new InvalidArgumentException('Unknown notification type.');
        }
        UserNotification::query()->firstOrCreate(['deduplication_key' => $key], ['user_id' => $userId, 'type' => $type]);
    }

}
