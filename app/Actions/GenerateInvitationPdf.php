<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\DocumentTemplate;
use App\Models\Invitation;
use App\Services\TemplateRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

class GenerateInvitationPdf
{
    public function __construct(
        protected TemplateRenderer $renderer
    ) {}

    /**
     * Generate invitation letter PDF instance.
     */
    public function execute(Invitation $invitation): DomPdfWrapper
    {
        $invitation->loadMissing(['school', 'tournament']);

        $template = DocumentTemplate::query()
            ->where('key', 'invitation_letter')
            ->where('is_active', true)
            ->first();

        $variables = [
            'nama_sekolah' => $invitation->school->name,
            'kota_sekolah' => $invitation->school->city,
            'nomor_surat' => $invitation->letter_number ?: '001/BJKI-IND/XI/2026',
            'tenggat_loi' => $invitation->tournament->loi_deadline?->translatedFormat('d F Y') ?: '14 Desember 2026',
            'tenggat_roster' => $invitation->tournament->roster_deadline?->translatedFormat('d F Y') ?: '10 Januari 2027',
        ];

        $renderedBody = $template
            ? $this->renderer->render($template->body, $variables)
            : "Dengan hormat,\nKami dari Panitia Basketball Jamboree Kaina Indonesia mengundang {$invitation->school->name} untuk berpartisipasi.";

        $data = [
            'invitation' => $invitation,
            'school' => $invitation->school,
            'tournament' => $invitation->tournament,
            'renderedBody' => $renderedBody,
            'signerName' => $template?->signer_name ?: 'Ketua Panitia Pelaksana',
            'signerTitle' => $template?->signer_title ?: 'Ketua Panitia',
        ];

        return Pdf::loadView('pdf.invitation-letter', $data)
            ->setPaper('a4', 'portrait');
    }
}
