<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\ExportLoiPdf;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LoiDownloadController extends Controller
{
    /**
     * Download official Letter of Intent (Bagian 6.1) PDF.
     */
    public function downloadPdf(Registration $registration, ExportLoiPdf $generator): Response
    {
        /** @var User|null $user */
        $user = auth()->user();
        if ($user && ! $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            $userSchoolId = $user->getAttributes()['school_id'] ?? null;
            if (! $userSchoolId || (int) $userSchoolId !== (int) $registration->school_id) {
                abort(403, 'Anda tidak memiliki hak untuk mengunduh formulir LOI ini.');
            }
        }

        activity('loi_download')
            ->performedOn($registration)
            ->causedBy($user)
            ->withProperties([
                'ip' => request()->ip(),
                'registration_id' => $registration->id,
            ])
            ->log('Mengunduh PDF Formulir Konfirmasi Keikutsertaan (LOI 6.1)');

        $pdf = $generator->execute($registration);
        $schoolSlug = Str::slug($registration->school->name ?: 'sekolah');

        return $pdf->download(sprintf('Formulir-LOI-6.1-%s.pdf', $schoolSlug));
    }
}
