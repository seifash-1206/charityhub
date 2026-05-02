<?php

namespace App\Jobs;

use App\Models\Certificate;
use App\Models\Donation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateCertificatePDF implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private Certificate $certificate) {}

    public function handle(): void
    {
        $campaign = $this->certificate->campaign;
        $user = $this->certificate->user;

        $qrCode = $this->generateQRCode($this->certificate->certificate_number);

        $pdf = Pdf::loadView('certificates.donation', [
            'certificate' => $this->certificate,
            'user' => $user,
            'campaign' => $campaign,
            'qrCode' => $qrCode,
        ]);

        $filename = "certificate_{$this->certificate->certificate_number}.pdf";
        $path = storage_path("app/certificates/{$filename}");

        if (!file_exists(storage_path('app/certificates'))) {
            mkdir(storage_path('app/certificates'), 0755, true);
        }

        $pdf->save($path);

        $this->certificate->update([
            'file_path' => "/storage/certificates/{$filename}",
        ]);
    }

    private function generateQRCode(string $certificateNumber): string
    {
        $url = route('certificates.verify', ['number' => $certificateNumber]);
        $qrCode = \QrCode::size(150)->generate($url);

        return base64_encode($qrCode);
    }
}
