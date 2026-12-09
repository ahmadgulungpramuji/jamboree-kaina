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

    public ?int $retention_days = 30;

    public ?string $committee_phone = '081234567890';

    public ?string $committee_email = 'panitia@jamboreekaina.id';

    public ?string $social_facebook = null;

    public ?string $social_instagram = null;

    public ?string $social_tiktok = null;

    public ?string $social_youtube = null;

    public ?string $social_x = null;

    public function mount(): void
    {
        $this->accent_color = (string) Setting::get('branding.accent_color', '#ea580c');
        $this->retention_days = (int) Setting::get('privacy.retention_days', 30);
        $this->committee_phone = (string) Setting::get('contact.committee_phone', '081234567890');
        $this->committee_email = (string) Setting::get('contact.committee_email', 'panitia@jamboreekaina.id');
        $this->social_facebook = (string) Setting::get('contact.social_facebook', '');
        $this->social_instagram = (string) Setting::get('contact.social_instagram', '');
        $this->social_tiktok = (string) Setting::get('contact.social_tiktok', '');
        $this->social_youtube = (string) Setting::get('contact.social_youtube', '');
        $this->social_x = (string) Setting::get('contact.social_x', '');

        $this->getSchema('form')?->fill([
            'accent_color' => $this->accent_color,
            'retention_days' => $this->retention_days,
            'committee_phone' => $this->committee_phone,
            'committee_email' => $this->committee_email,
            'social_facebook' => $this->social_facebook,
            'social_instagram' => $this->social_instagram,
            'social_tiktok' => $this->social_tiktok,
            'social_youtube' => $this->social_youtube,
            'social_x' => $this->social_x,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Identitas Visual & Branding')
                    ->description('Warna aksen sistem. Logo turnamen dikelola di menu Branding & Logo.')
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
                    ->description('Kontak resmi dan tautan sosial media yang ditampilkan kepada pendaftar di portal.')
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
                        Grid::make(2)->schema([
                            TextInput::make('social_facebook')
                                ->label('Facebook')
                                ->url()
                                ->placeholder('https://facebook.com/namaakun')
                                ->helperText('Opsional. Kosongkan jika tidak digunakan.'),
                            TextInput::make('social_instagram')
                                ->label('Instagram')
                                ->url()
                                ->placeholder('https://instagram.com/namaakun')
                                ->helperText('Opsional. Kosongkan jika tidak digunakan.'),
                            TextInput::make('social_tiktok')
                                ->label('TikTok')
                                ->url()
                                ->placeholder('https://tiktok.com/@namaakun')
                                ->helperText('Opsional. Kosongkan jika tidak digunakan.'),
                            TextInput::make('social_youtube')
                                ->label('YouTube')
                                ->url()
                                ->placeholder('https://youtube.com/@namaakun')
                                ->helperText('Opsional. Kosongkan jika tidak digunakan.'),
                            TextInput::make('social_x')
                                ->label('X (Twitter)')
                                ->url()
                                ->placeholder('https://x.com/namaakun')
                                ->helperText('Opsional. Kosongkan jika tidak digunakan.'),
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

        Setting::set('branding.accent_color', $data['accent_color'] ?? '#ea580c', 'branding', $user->id);
        Setting::set('privacy.retention_days', (int) ($data['retention_days'] ?? 30), 'privacy', $user->id);
        Setting::set('contact.committee_phone', $data['committee_phone'] ?? '081234567890', 'contact', $user->id);
        Setting::set('contact.committee_email', $data['committee_email'] ?? 'panitia@jamboreekaina.id', 'contact', $user->id);
        Setting::set('contact.social_facebook', $data['social_facebook'] ?? '', 'contact', $user->id);
        Setting::set('contact.social_instagram', $data['social_instagram'] ?? '', 'contact', $user->id);
        Setting::set('contact.social_tiktok', $data['social_tiktok'] ?? '', 'contact', $user->id);
        Setting::set('contact.social_youtube', $data['social_youtube'] ?? '', 'contact', $user->id);
        Setting::set('contact.social_x', $data['social_x'] ?? '', 'contact', $user->id);

        BrandingTheme::forgetCache();

        Notification::make()
            ->title('Pengaturan berhasil disimpan')
            ->success()
            ->send();
    }
}
