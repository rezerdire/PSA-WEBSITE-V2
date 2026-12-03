<?php

namespace App\Filament\Resources\CertificateAttempts\Pages;

use App\Filament\Resources\CertificateAttempts\CertificateAttemptResource;
use Filament\Resources\Pages\ListRecords;

class ListCertificateAttempts extends ListRecords
{
    protected static string $resource = CertificateAttemptResource::class;

    public function getSubheading(): ?string
    {
        return 'PDF prepared means the server generated a response. Browser saves and cancellations cannot be confirmed. Counts exclude previews and failed requests.';
    }
}
