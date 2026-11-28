<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentType: string
{
    case LOI_SIGNED = 'loi_signed';
    case REPORT_CARD = 'report_card';
    case BIRTH_CERT = 'birth_cert';
    case FAMILY_CARD = 'family_card';
    case STUDENT_CARD = 'student_card';
    case PHOTO = 'photo';
    case PAYMENT_PROOF = 'payment_proof';

    public function label(): string
    {
        return match ($this) {
            self::LOI_SIGNED => 'Surat LOI Bertanda Tangan & Stempel',
            self::REPORT_CARD => 'Scan Rapor Semester Terakhir Dilegalisir',
            self::BIRTH_CERT => 'Scan Akta Kelahiran',
            self::FAMILY_CARD => 'Scan Kartu Keluarga (KK)',
            self::STUDENT_CARD => 'Scan Kartu Pelajar / Surat Keterangan Aktif',
            self::PHOTO => 'Pas Foto 3x4 / Softcopy ID Card',
            self::PAYMENT_PROOF => 'Bukti Pembayaran Pendaftaran',
        };
    }
}
