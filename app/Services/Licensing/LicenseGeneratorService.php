<?php

namespace App\Services\Licensing;

use Carbon\Carbon;

class LicenseGeneratorService
{
    /**
     * توليد ترخيص مشفر وموقع رقمياً بالمفتاح السري للمطور
     */
    public static function generateLicense(array $params, ?string $secretKeyBase64 = null): array
    {
        $secretKeyBase64 = $secretKeyBase64 ?: env('SANAD_SECRET_KEY');

        if (! $secretKeyBase64) {
            $secretKeyFile = storage_path('app/.developer/sanad_secret.key');
            if (file_exists($secretKeyFile)) {
                $secretKeyBase64 = trim((string) file_get_contents($secretKeyFile));
            }
        }

        if (! $secretKeyBase64) {
            throw new \RuntimeException('لا يمكن توليد الترخيص: المفتاح السري للمطور (SANAD_SECRET_KEY) غير متوفر.');
        }

        $secretKey = base64_decode($secretKeyBase64);
        if (strlen($secretKey) !== 64) {
            throw new \InvalidArgumentException('المفتاح السري للمطور غير صالح (يجب أن يكون بطول 64 بايت لمفتاح Ed25519).');
        }

        $type = $params['type'] ?? 'trial';
        $isTrial = $type === 'trial';

        $expiresAt = null;
        if (! empty($params['expires_at'])) {
            $expiresAt = Carbon::parse($params['expires_at'])->format('Y-m-d');
        } else {
            $days = isset($params['days']) ? (int) $params['days'] : ($isTrial ? config('licensing.trial.default_days', 30) : 0);
            if ($days > 0) {
                $expiresAt = Carbon::now()->addDays($days)->format('Y-m-d');
            }
        }

        $payload = [
            'license_id' => 'LIC-'.strtoupper(substr(md5(uniqid('', true)), 0, 10)),
            'hwid' => trim($params['hwid'] ?? '*'),
            'type' => $type,
            'client_name' => trim($params['client_name'] ?? ($isTrial ? 'عميل النسخة التجريبية' : 'صندوق التأمين الخاص')),
            'issued_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'expires_at' => $expiresAt,
            'max_members' => isset($params['max_members']) ? (int) $params['max_members'] : ($isTrial ? config('licensing.trial.max_members', 50) : null),
            'watermark' => $params['watermark'] ?? $isTrial,
            'watermark_text' => $params['watermark_text'] ?? ($isTrial ? config('licensing.trial.watermark_text') : null),
            'issuer' => 'Haitham Mohamed (Lead Architect)',
        ];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = sodium_crypto_sign_detached($payloadJson, $secretKey);
        $signatureBase64 = base64_encode($signature);

        $licensePackage = [
            'payload' => $payload,
            'signature' => $signatureBase64,
        ];

        $packageJson = json_encode($licensePackage, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encodedString = base64_encode(json_encode($licensePackage, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return [
            'license_id' => $payload['license_id'],
            'payload' => $payload,
            'signature' => $signatureBase64,
            'json_package' => $packageJson,
            'serial_key' => $encodedString,
        ];
    }
}
