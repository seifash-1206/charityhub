<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\JsonResponse;

class CertificateController extends Controller
{
    public function userCertificates(): JsonResponse
    {
        return response()->json(
            auth()->user()->certificates()->with('campaign')->latest()->paginate(15)
        );
    }

    public function download(Certificate $certificate): JsonResponse
    {
        $this->authorize('view', $certificate);

        $certificate->markDownloaded();

        return response()->json([
            'message' => 'Certificate marked as downloaded',
            'file_url' => $certificate->file_path,
        ]);
    }

    public function show(Certificate $certificate): JsonResponse
    {
        $this->authorize('view', $certificate);

        return response()->json($certificate->load('user', 'campaign'));
    }
}
