<?php

namespace App\Services;

use App\Models\ApplicationDocument;
use App\Models\DutyApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ProformaPdfService
{
    public function generateAndSign(DutyApplication $application): array
    {
        $snapshot = $application->snapshot_json ?? [];
        $qrToken = 'PRF-' . $application->id . '-' . strtoupper(Str::random(10));

        $qrPayload = json_encode([
            'type'           => 'UEDBMS_PROFORMA',
            'application_no' => $application->application_no,
            'token'          => $qrToken,
            'bps'            => $snapshot['bps_scale'] ?? null,
        ], JSON_UNESCAPED_SLASHES);

        $qrSvg = QrCode::format('svg')->size(120)->margin(1)->generate($qrPayload);
        $qrBase64 = base64_encode($qrSvg);

        $generatedAt = now()->format('d M Y, h:i A');

        $pdf = Pdf::loadView('pdf.proforma', [
            'application' => $application,
            'snapshot'    => $snapshot,
            'qrToken'     => $qrToken,
            'qrBase64'    => $qrBase64,
            'generatedAt' => $generatedAt,
        ])->setPaper('a4', 'portrait');

        $pdfBinary = $pdf->output();
        $sha256 = hash('sha256', $pdfBinary);

        $relativePath = "applications/{$application->id}/proforma_{$application->application_no}.pdf";
        Storage::disk('local')->put($relativePath, $pdfBinary);

        $document = ApplicationDocument::updateOrCreate(
            [
                'duty_application_id' => $application->id,
                'document_type'       => 'proforma',
            ],
            [
                'disk'            => 'local',
                'file_path'       => $relativePath,
                'original_name'   => "Proforma_{$application->application_no}.pdf",
                'mime_type'       => 'application/pdf',
                'file_size_bytes' => strlen($pdfBinary),
                'sha256_hash'     => $sha256,
                'exif_stripped'   => true,
                'uploaded_at'     => now(),
            ]
        );

        $expiresAt = now()->addMinutes(15);

        $signedUrl = URL::temporarySignedRoute(
            'api.v1.applications.documents.download',
            $expiresAt,
            [
                'id'    => $application->id,
                'docId' => $document->id,
            ]
        );

        return [
            'document_id' => $document->id,
            'qr_token'    => $qrToken,
            'sha256_hash' => $sha256,
            'expires_at'  => $expiresAt->toIso8601String(),
            'signed_url'  => $signedUrl,
        ];
    }

    public function buildSignedDownloadUrl(ApplicationDocument $document, int $minutes = 15): string
    {
        return URL::temporarySignedRoute(
            'api.v1.applications.documents.download',
            now()->addMinutes($minutes),
            [
                'id'    => $document->duty_application_id,
                'docId' => $document->id,
            ]
        );
    }
}