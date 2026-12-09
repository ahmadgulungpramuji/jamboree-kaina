@php
    $primaryLogo = \App\Support\BrandingTheme::primaryLogo();
    $supportingLogo = \App\Support\BrandingTheme::logos()
        ->filter(static fn ($logo): bool => ! $logo->is_primary)
        ->first();

    $primaryPath = $primaryLogo?->absolute_path;
    $supportPath = $supportingLogo?->absolute_path;
@endphp
@if (($primaryPath !== null && $primaryPath !== '' && is_file($primaryPath)) || ($supportPath !== null && $supportPath !== '' && is_file($supportPath)))
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
        <tr>
            <td style="vertical-align: middle;">
                @if ($primaryPath !== null && $primaryPath !== '' && is_file($primaryPath))
                    <img src="{{ $primaryPath }}" style="height: 16mm; width: auto;" alt="Logo Kaina Indonesia">
                @endif
            </td>
            <td style="vertical-align: middle; text-align: right;">
                @if ($supportPath !== null && $supportPath !== '' && is_file($supportPath))
                    <img src="{{ $supportPath }}" style="height: 11mm; width: auto;" alt="{{ $supportingLogo->alt_text }}">
                @endif
            </td>
        </tr>
    </table>
@endif
