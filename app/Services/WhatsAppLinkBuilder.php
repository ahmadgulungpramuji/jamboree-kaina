<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invitation;
use App\Models\MessageTemplate;

class WhatsAppLinkBuilder
{
    public function __construct(
        protected TemplateRenderer $renderer
    ) {}

    /**
     * Build WhatsApp wa.me direct link with pre-filled message.
     */
    public function build(Invitation $invitation, MessageTemplate $template, ?string $recipientPhone = null): ?string
    {
        $phone = $recipientPhone ?: $invitation->school->phone;

        if (blank($phone)) {
            return null;
        }

        // Normalize Indonesian phone number (e.g. 0812... -> 62812...)
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62'.substr($cleanPhone, 1);
        }

        $variables = [
            'nama_sekolah' => $invitation->school->name,
            'nama_kontak' => $invitation->school->contact_name ?: 'Pelatih / Pengurus Tim',
            'nama_pelatih' => $invitation->school->contact_name ?: 'Pelatih / Pengurus Tim',
            'nomor_surat' => $invitation->letter_number ?: '-',
            'tautan_undangan' => $invitation->getMagicLinkUrlAttribute(),
            'tenggat_loi' => $invitation->tournament->loi_deadline?->translatedFormat('d F Y') ?: '14 Desember 2026',
            'pot_rekomendasi' => $invitation->suggested_pot?->label() ?: 'Pot 2 (Regional Seed)',
            'kota_sekolah' => $invitation->school->city,
        ];

        $renderedText = $this->renderer->render($template->body, $variables);

        return 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($renderedText);
    }
}
