<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use App\Support\BrandingTheme;
use BackedEnum;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class SystemSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Sistem';

    protected static ?string $title = 'Pengaturan Sistem & Branding';

    protected string $view = 'filament.pages.system-settings';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public ?string $accent_color = '#ea580c';

    /** @var string|array<int, string>|null */
    public string|array|null $logo_path = null;

    public ?int $retention_days = 30;

    public ?string $committee_phone = '081234567890';

    public ?string $committee_email = 'panitia@jamboreekaina.id';

    public function mount(): void
    {
        $this->accent_color = (string) Setting::get('branding.accent_color', '#ea580c');
        $rawLogo = Setting::get('branding.logo_path');
        $this->logo_path = is_string($rawLogo) && $rawLogo !== '' ? $rawLogo : null;
        $this->retention_days = (int) Setting::get('privacy.retention_days', 30);
        $this->committee_phone = (string) Setting::get('contact.committee_phone', '081234567890');
        $this->committee_email = (string) Setting::get('contact.committee_email', 'panitia@jamboreekaina.id');

        $this->getSchema('form')?->fill([
            'accent_color' => $this->accent_color,
            'logo_path' => $this->logo_path,
            'retention_days' => $this->retention_days,
            'committee_phone' => $this->committee_phone,
            'committee_email' => $this->committee_email,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Identitas Visual & Branding')
                    ->description('Warna aksen sistem dan logo.')
                    ->schema([
                        Grid::make(2)->schema([
                            ColorPicker::make('accent_color')
                                ->label('Warna Aksen Utama')
                                ->helperText('Default: Oranye Basket (#ea580c). Rasio kontras minimal 3,0:1 terhadap teks tombol.')
                                ->rule(static function (): Closure {
                                    return static function (string $attribute, mixed $value, Closure $fail): void {
                                        if (! is_string($value) || ! BrandingTheme::meetsContrastRequirement($value)) {
                                            $fail('Warna aksen harus memiliki rasio kontras minimal 3,0:1 terhadap teks tombol agar tetap aksesibel.');
                                        }
                                    };
                                })
                                ->required(),
                            FileUpload::make('logo_path')
                                ->label('Logo Resmi Turnamen')
                                ->disk('public')
                                ->directory('branding')
                                ->image()
                                ->maxSize(2048)
                                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                                ->helperText('Opsional. Format PNG, JPG, WEBP, atau SVG (maks. 2 MB).'),
                        ]),
                    ]),
                Section::make('Privasi & Retensi Data (UU PDP)')
                    ->description('Batas waktu penyimpanan berkas identitas sensitif pemain (NISN, KK, Akta) sebelum dihapus permanen oleh sistem.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('retention_days')
                                ->label('Masa Retensi Berkas Pemain (Hari)')
                                ->numeric()
                                ->suffix('Hari setelah turnamen selesai')
                                ->default(30)
                                ->required(),
                        ]),
                    ]),
                Section::make('Informasi Narahubung Panitia')
                    ->description('Kontak resmi yang ditampilkan kepada pendaftar di portal.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('committee_phone')
                                ->label('Nomor WhatsApp Panitia')
                                ->tel()
                                ->required(),
                            TextInput::make('committee_email')
                                ->label('Email Resmi Panitia')
                                ->email()
                                ->required(),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User && $user->hasRole(UserRole::SUPER_ADMIN->value), 403);

        /** @var array<string, mixed> $data */
        $data = $this->getSchema('form')?->getState() ?? [];

        $rawLogo = $data['logo_path'] ?? null;
        $logoPath = is_array($rawLogo) ? (reset($rawLogo) ?: null) : (is_string($rawLogo) && $rawLogo !== '' ? $rawLogo : null);

        Setting::set('branding.accent_color', $data['accent_color'] ?? '#ea580c', 'branding', $user->id);
        Setting::set('branding.logo_path', $logoPath, 'branding', $user->id);
        Setting::set('privacy.retention_days', (int) ($data['retention_days'] ?? 30), 'privacy', $user->id);
        Setting::set('contact.committee_phone', $data['committee_phone'] ?? '081234567890', 'contact', $user->id);
        Setting::set('contact.committee_email', $data['committee_email'] ?? 'panitia@jamboreekaina.id', 'contact', $user->id);

        BrandingTheme::forgetCache();

        Notification::make()
            ->title('Pengaturan berhasil disimpan')
            ->success()
            ->send();
    }
}
