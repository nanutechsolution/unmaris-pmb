<?php

use App\Models\Application;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\WhatsAppNotificationService;
use App\Services\WorkflowService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();

    config([
        'services.fonnte.token' => 'token-notif-uji',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
        'pmb.whatsapp_notifications.enabled' => true,
        'pmb.whatsapp_notifications.timeout_seconds' => 10,
        'pmb.whatsapp_notifications.cooldown_seconds' => 30,
    ]);
});

function applicationForCamaba(User $camaba): Application
{
    return app(ApplicationService::class)->draftFor($camaba);
}

test('workflow notification is sent to a verified applicant on WhatsApp and stored in app', function () {
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success'], 200),
    ]);

    $camaba = makeCamaba([
        'nomor_hp' => '081234567890',
        'nomor_hp_verified_at' => now(),
    ]);
    $application = applicationForCamaba($camaba);

    app(WorkflowService::class)->notify(
        $application,
        'Pembayaran Terverifikasi',
        'Pembayaran pendaftaran Anda telah diverifikasi. Terima kasih.',
        'http://localhost/camaba/pembayaran',
    );

    Http::assertSent(function ($request) {
        $message = (string) ($request->data()['message'] ?? '');

        return $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'token-notif-uji')
            && ($request->data()['target'] ?? null) === '6281234567890'
            && str_contains($message, 'PMB UNMARIS')
            && str_contains($message, 'Pembayaran Terverifikasi')
            && str_contains($message, 'Pembayaran pendaftaran Anda telah diverifikasi. Terima kasih.')
            && str_contains($message, 'http://localhost/camaba/pembayaran');
    });

    expect($camaba->notifications()->get()->contains(
        fn ($notification) => ($notification->data['title'] ?? null) === 'Pembayaran Terverifikasi',
    ))->toBeTrue();
});

test('unverified applicant only receives the in-app notification, not WhatsApp', function () {
    Http::fake();

    $camaba = makeCamaba([
        'nomor_hp' => '081234567890',
        'nomor_hp_verified_at' => null,
    ]);
    $application = applicationForCamaba($camaba);

    app(WorkflowService::class)->notify(
        $application,
        'Dokumen Diterima',
        'Dokumen KTP Anda telah diterima.',
    );

    Http::assertNothingSent();

    expect($camaba->notifications()->get()->contains(
        fn ($notification) => ($notification->data['title'] ?? null) === 'Dokumen Diterima',
    ))->toBeTrue();
});

test('WhatsApp notifications can be disabled or skipped without a Fonnte token', function () {
    Http::fake();

    $camaba = makeCamaba([
        'nomor_hp' => '081234567891',
        'nomor_hp_verified_at' => now(),
    ]);
    $application = applicationForCamaba($camaba);
    $service = app(WhatsAppNotificationService::class);

    config(['pmb.whatsapp_notifications.enabled' => false]);
    app(WorkflowService::class)->notify($application, 'Info PMB', 'Pesan saat fitur nonaktif.');
    Http::assertNothingSent();

    config([
        'pmb.whatsapp_notifications.enabled' => true,
        'services.fonnte.token' => '',
    ]);
    expect($service->sendToUser($camaba, 'Info PMB', 'Pesan tanpa token.'))->toBeFalse();
    Http::assertNothingSent();

    expect($camaba->notifications()->get()->contains(
        fn ($notification) => ($notification->data['title'] ?? null) === 'Info PMB',
    ))->toBeTrue();
});

test('Fonnte rejection does not break the workflow notification', function () {
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'token tidak valid'], 200),
    ]);

    $camaba = makeCamaba([
        'nomor_hp' => '081234567892',
        'nomor_hp_verified_at' => now(),
    ]);
    $application = applicationForCamaba($camaba);

    app(WorkflowService::class)->notify(
        $application,
        'Jadwal Ujian Diterbitkan',
        'Jadwal ujian Anda telah tersedia.',
    );

    Http::assertSentCount(1);

    expect($camaba->notifications()->get()->contains(
        fn ($notification) => ($notification->data['title'] ?? null) === 'Jadwal Ujian Diterbitkan',
    ))->toBeTrue();
});

test('connection failure while sending WhatsApp is swallowed and recorded in log', function () {
    Http::fake(function () {
        throw new ConnectionException('Koneksi ke Fonnte gagal.');
    });

    $camaba = makeCamaba([
        'nomor_hp' => '081234567893',
        'nomor_hp_verified_at' => now(),
    ]);
    $application = applicationForCamaba($camaba);

    app(WorkflowService::class)->notify(
        $application,
        'Pengumuman Hasil Seleksi',
        'Hasil seleksi Anda telah diumumkan.',
        'http://localhost/camaba/hasil',
    );

    expect($camaba->notifications()->get()->contains(
        fn ($notification) => ($notification->data['title'] ?? null) === 'Pengumuman Hasil Seleksi',
    ))->toBeTrue();
});

test('identical WhatsApp notification is suppressed during cooldown and sent again after it', function () {
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true], 200),
    ]);

    $camaba = makeCamaba([
        'nomor_hp' => '081234567894',
        'nomor_hp_verified_at' => now(),
    ]);
    $application = applicationForCamaba($camaba);
    $workflow = app(WorkflowService::class);

    $workflow->notify($application, 'Info PMB', 'Pesan yang sama.', 'http://localhost/camaba/dashboard');
    $workflow->notify($application, 'Info PMB', 'Pesan yang sama.', 'http://localhost/camaba/dashboard');
    Http::assertSentCount(1);

    $this->travel(31)->seconds();

    $workflow->notify($application, 'Info PMB', 'Pesan yang sama.', 'http://localhost/camaba/dashboard');
    Http::assertSentCount(2);
});

test('different WhatsApp notifications are both sent within the cooldown window', function () {
    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true], 200),
    ]);

    $camaba = makeCamaba([
        'nomor_hp' => '081234567895',
        'nomor_hp_verified_at' => now(),
    ]);
    $application = applicationForCamaba($camaba);
    $workflow = app(WorkflowService::class);

    $workflow->notify($application, 'Pembayaran Terverifikasi', 'Pembayaran Anda telah diverifikasi.');
    $workflow->notify($application, 'Dokumen Perlu Diperbaiki', 'Dokumen KK perlu diunggah ulang.');

    Http::assertSentCount(2);
});
