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

    /**
     * Document types that may be uploaded from the portal documents step (step 3).
     * The profile photo is managed in the roster step, so it stays hidden here;
     * the PHOTO case itself is kept for stored photo documents.
     *
     * @return list<self>
     */
    public static function uploadableCases(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $type): bool => $type !== self::PHOTO,
        ));
    }

    /**
     * Document types collected in the portal documents step (step 3),
     * excluding the roster profile photo and payment proofs.
     *
     * @return list<self>
     */
    public static function portalCases(): array
    {
        return [
            self::LOI_SIGNED,
            self::BIRTH_CERT,
            self::REPORT_CARD,
            self::FAMILY_CARD,
            self::STUDENT_CARD,
        ];
    }

    /**
     * Short label used on portal category cards.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::LOI_SIGNED => 'Surat LOI',
            self::REPORT_CARD => 'Rapor / NISN',
            self::BIRTH_CERT => 'Akta Kelahiran',
            self::FAMILY_CARD => 'Kartu Keluarga (KK)',
            self::STUDENT_CARD => 'Kartu Pelajar (KTM)',
            self::PHOTO => 'Foto Profil',
            self::PAYMENT_PROOF => 'Bukti Pembayaran',
        };
    }

    /**
     * Filename keywords used to auto-suggest the document type when a
     * ZIP archive is imported in bulk (lowercase substrings).
     *
     * @return list<string>
     */
    public function keywords(): array
    {
        return match ($this) {
            self::LOI_SIGNED => ['loi', 'letter of intent', 'surat pernyataan'],
            self::REPORT_CARD => ['rapor', 'raport', 'report card', 'reportcard'],
            self::BIRTH_CERT => ['akta', 'kelahiran', 'birth cert', 'birthcert'],
            self::FAMILY_CARD => ['kk', 'kartu keluarga', 'familycard', 'family card'],
            self::STUDENT_CARD => ['ktm', 'kartu pelajar', 'kartu siswa', 'student card', 'studentcard'],
            self::PHOTO => ['foto', 'photo'],
            self::PAYMENT_PROOF => ['bukti', 'payment', 'transfer'],
        };
    }

    /**
     * Detect the document type suggested by a filename. More specific
     * keywords win so e.g. "kk" never shadows "kartu pelajar".
     */
    public static function fromFilename(string $filename): ?self
    {
        $name = mb_strtolower($filename);

        foreach ([self::STUDENT_CARD, self::FAMILY_CARD, self::BIRTH_CERT, self::REPORT_CARD, self::LOI_SIGNED] as $type) {
            foreach ($type->keywords() as $keyword) {
                if (str_contains($name, $keyword)) {
                    return $type;
                }
            }
        }

        return null;
    }

    /**
     * Multi-page / official documents are only accepted as PDF.
     */
    public function isPdfOnly(): bool
    {
        /** @var list<string> $pdfOnly */
        $pdfOnly = config('documents.pdf_only_types', ['report_card', 'loi_signed']);

        return in_array($this->value, $pdfOnly, true);
    }

    /**
     * Whether one school-level document of this type covers every player
     * (currently Kartu Keluarga).
     */
    public function schoolLevelCoversPlayers(): bool
    {
        /** @var list<string> $covering */
        $covering = config('documents.school_level_covers_players', ['family_card']);

        return in_array($this->value, $covering, true);
    }

    /**
     * Whether this type may be uploaded once at school/registration level.
     */
    public function allowsSchoolLevel(): bool
    {
        return in_array($this, [self::LOI_SIGNED, self::FAMILY_CARD, self::STUDENT_CARD], true);
    }

    /**
     * Accepted file extensions for uploads of this type.
     *
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return $this->isPdfOnly() ? ['pdf'] : ['pdf', 'jpg', 'jpeg', 'png'];
    }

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
