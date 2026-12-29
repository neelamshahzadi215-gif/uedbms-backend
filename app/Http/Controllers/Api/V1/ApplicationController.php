<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreApplicationRequest;
use App\Http\Requests\Api\V1\UploadNocRequest;
use App\Http\Resources\Api\V1\DutyApplicationResource;
use App\Models\ApplicationDocument;
use App\Models\CenterVacancy;
use App\Models\DutyApplication;
use App\Services\ProformaPdfService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function __construct(private readonly ProformaPdfService $proformaPdfService) {}

    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $userBps = (int) preg_replace('/\D/', '', (string) $user->bps_scale);

        if ($userBps <= 0 || empty($user->designation) || empty($user->college_name)) {
            return ApiResponse::error('Complete your service profile (BPS, designation, college) before applying.', 422);
        }

        $vacancy = CenterVacancy::with('center.session')->findOrFail($data['center_vacancy_id']);
        $center = $vacancy->center;
        $session = $center->session;

        if (! $center->is_active || $session->status !== 'published') {
            return ApiResponse::error('This exam session or center is not open for applications.', 422);
        }

        if ($session->application_deadline && now()->startOfDay()->gt($session->application_deadline)) {
            return ApiResponse::error('Application deadline has passed for this session.', 422);
        }

        if ($userBps < $vacancy->min_bps || $userBps > $vacancy->max_bps) {
            return ApiResponse::error("Your BPS ({$user->bps_scale}) is not eligible for {$vacancy->role_title} (requires BPS {$vacancy->min_bps}-{$vacancy->max_bps}).", 422);
        }

        $alreadyApplied = DutyApplication::where('user_id', $user->id)
            ->where('center_vacancy_id', $vacancy->id)
            ->exists();

        if ($alreadyApplied) {
            return ApiResponse::error('You have already applied for this vacancy.', 409);
        }

        $application = DB::transaction(function () use ($user, $userBps, $vacancy, $center, $session) {
            $lockedVacancy = CenterVacancy::whereKey($vacancy->id)->lockForUpdate()->first();

            if ($lockedVacancy->filled_slots >= $lockedVacancy->total_slots) {
                return null;
            }

            $lockedVacancy->increment('filled_slots');

            // FR-024: Immutable profile & duty snapshot at time of application
            $snapshot = [
                'captured_at'   => now()->toIso8601String(),
                'user_id'       => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'phone'         => $user->phone,
                'bps_scale'     => $user->bps_scale,
                'bps_numeric'   => $userBps,
                'designation'   => $user->designation,
                'college_name'  => $user->college_name,
                'session_code'  => $session->code,
                'session_title' => $session->title,
                'center_code'   => $center->center_code,
                'center_name'   => $center->name,
                'role_code'     => $vacancy->role_code,
                'role_title'    => $vacancy->role_title,
                'daily_rate'    => (string) $vacancy->daily_rate,
            ];

            return DutyApplication::create([
                'user_id'           => $user->id,
                'exam_session_id'   => $session->id,
                'exam_center_id'    => $center->id,
                'center_vacancy_id' => $lockedVacancy->id,
                'application_no'    => 'APP-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
                'snapshot_json'     => $snapshot,
                'status'            => 'noc_draft',
            ]);
        });

        if (! $application) {
            return ApiResponse::error('No slots remaining for this role at the selected center.', 409);
        }

        $application->load(['session', 'center', 'vacancy']);

        return ApiResponse::success([
            'application' => new DutyApplicationResource($application),
        ], 'Duty application created in noc_draft state. Download Proforma and upload signed NOC.', 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $application = DutyApplication::with(['session', 'center', 'vacancy', 'documents', 'dutyOrder'])
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (! $application) {
            return ApiResponse::error('Application not found.', 404);
        }

        $application->documents->transform(function (ApplicationDocument $doc) {
            $doc->signed_url = $this->proformaPdfService->buildSignedDownloadUrl($doc);
            return $doc;
        });

        return ApiResponse::success([
            'application' => new DutyApplicationResource($application),
        ], 'Application details retrieved.');
    }

    public function proforma(Request $request, int $id): JsonResponse
    {
        $application = DutyApplication::where('user_id', $request->user()->id)->find($id);

        if (! $application) {
            return ApiResponse::error('Application not found.', 404);
        }

        $result = $this->proformaPdfService->generateAndSign($application);

        return ApiResponse::success($result, 'Proforma PDF generated with signed temporary URL.');
    }

    public function uploadNoc(UploadNocRequest $request, int $id): JsonResponse
    {
        $application = DutyApplication::where('user_id', $request->user()->id)->find($id);

        if (! $application) {
            return ApiResponse::error('Application not found.', 404);
        }

        if (! $application->canTransitionTo('noc_submitted')) {
            return ApiResponse::error("Cannot upload NOC while application is in '{$application->status}' state.", 422);
        }

        $file = $request->file('noc_file');
        $mimeType = $file->getMimeType();
        $rawBinary = file_get_contents($file->getRealPath());

        $isJpeg = in_array($mimeType, ['image/jpeg', 'image/jpg'], true);
        $cleanBinary = $isJpeg ? $this->stripJpegExif($rawBinary) : $rawBinary;
        $sha256 = hash('sha256', $cleanBinary);

        $extension = $isJpeg ? 'jpg' : 'pdf';
        $relativePath = "applications/{$application->id}/noc_" . now()->format('YmdHis') . ".{$extension}";

        Storage::disk('local')->put($relativePath, $cleanBinary);

        $document = DB::transaction(function () use ($application, $relativePath, $file, $mimeType, $cleanBinary, $sha256, $isJpeg) {
            $doc = ApplicationDocument::updateOrCreate(
                [
                    'duty_application_id' => $application->id,
                    'document_type'       => 'noc',
                ],
                [
                    'disk'            => 'local',
                    'file_path'       => $relativePath,
                    'original_name'   => $file->getClientOriginalName(),
                    'mime_type'       => $mimeType,
                    'file_size_bytes' => strlen($cleanBinary),
                    'sha256_hash'     => $sha256,
                    'exif_stripped'   => $isJpeg,
                    'uploaded_at'     => now(),
                ]
            );

            $application->update([
                'status'           => 'noc_submitted',
                'rejection_reason' => null,
                'submitted_at'     => now(),
            ]);

            return $doc;
        });

        return ApiResponse::success([
            'application_id' => $application->id,
            'status'         => $application->status,
            'document'       => [
                'id'            => $document->id,
                'document_type' => $document->document_type,
                'mime_type'     => $document->mime_type,
                'file_size'     => $document->file_size_bytes,
                'sha256_hash'   => $document->sha256_hash,
                'exif_stripped' => $document->exif_stripped,
                'signed_url'    => $this->proformaPdfService->buildSignedDownloadUrl($document),
            ],
        ], 'NOC uploaded, EXIF stripped, SHA-256 recorded, and status moved to noc_submitted.', 201);
    }

    public function downloadDocument(Request $request, int $id, int $docId): StreamedResponse|JsonResponse
    {
        if (! $request->hasValidSignature()) {
            return ApiResponse::error('Invalid or expired signed URL.', 403);
        }

        $document = ApplicationDocument::where('duty_application_id', $id)->find($docId);

        if (! $document || ! Storage::disk($document->disk)->exists($document->file_path)) {
            return ApiResponse::error('Document not found.', 404);
        }

        return Storage::disk($document->disk)->response($document->file_path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    private function stripJpegExif(string $binary): string
    {
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $image = @imagecreatefromstring($binary);
            if ($image !== false) {
                ob_start();
                imagejpeg($image, null, 90);
                $stripped = ob_get_clean();
                imagedestroy($image);

                if (is_string($stripped) && $stripped !== '') {
                    return $stripped;
                }
            }
        }

        if (strlen($binary) > 4 && substr($binary, 0, 2) === "\xFF\xD8") {
            $out = "\xFF\xD8";
            $pos = 2;
            $len = strlen($binary);

            while ($pos < $len - 1) {
                if ($binary[$pos] !== "\xFF") {
                    $out .= substr($binary, $pos);
                    break;
                }
                $marker = $binary[$pos + 1];
                if ($marker === "\xDA" || $marker === "\xD9") {
                    $out .= substr($binary, $pos);
                    break;
                }
                $segLen = unpack('n', substr($binary, $pos + 2, 2))[1];
                if ($marker !== "\xE1") {
                    $out .= substr($binary, $pos, 2 + $segLen);
                }
                $pos += 2 + $segLen;
            }

            return $out;
        }

        return $binary;
    }
}