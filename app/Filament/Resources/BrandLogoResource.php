<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\BrandLogoResource\Pages;
use App\Models\BrandLogo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class BrandLogoResource extends Resource
{
    protected static ?string $model = BrandLogo::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Branding & Logo';

    protected static ?string $modelLabel = 'Logo Brand';

    protected static ?string $pluralModelLabel = 'Daftar Logo Brand';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Identitas Logo')
                    ->description('Logo tampil pada beranda, navbar, portal, panel admin, dan dokumen PDF resmi.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Logo')
                                ->placeholder('Kaina Indonesia / PERBASI')
                                ->required(),
                            TextInput::make('slug')
                                ->label('Slug')
                                ->placeholder('kaina')
                                ->unique(ignoreRecord: true)
                                ->required(),
                            TextInput::make('alt_text')
                                ->label('Teks Alternatif (Alt)')
                                ->placeholder('Logo Kaina Indonesia')
                                ->required(),
                            TextInput::make('sort_order')
                                ->label('Urutan Tampil')
                                ->numeric()
                                ->default(static fn (): int => ((int) BrandLogo::query()->max('sort_order')) + 1)
                                ->required(),
                            Toggle::make('is_active')
                                ->label('Tampil di Situs')
                                ->helperText('Nonaktifkan untuk menyembunyikan dari tampilan tanpa menghapus data.')
                                ->default(true),
                            Toggle::make('is_primary')
                                ->label('Logo Utama')
                                ->helperText('Logo utama dipakai pada navbar, favicon, dan dokumen resmi. Hanya satu logo utama yang aktif.')
                                ->default(false),
                        ]),
                    ]),
                Section::make('Berkas Gambar')
                    ->description('Unggah logo resmi. PNG/JPEG agar dapat dipakai pada dokumen PDF (maks. 2 MB).')
                    ->schema([
                        FileUpload::make('image_path')
                            ->label('Berkas Logo')
                            ->disk('public')
                            ->directory('branding')
                            ->image()
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/png', 'image/jpeg'])
                            ->imagePreviewHeight('120')
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Logo')
                    ->imageHeight(40),
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->toggleable(),
                IconColumn::make('is_primary')
                    ->label('Logo Utama')
                    ->boolean(),
                ToggleColumn::make('is_active')
                    ->label('Tampil di Situs'),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label('Disembunyikan Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
                    ->label('Tampilkan yang disembunyikan'),
            ])
            ->actions([
                Action::make('setPrimary')
                    ->label('Jadikan Logo Utama')
                    ->icon('heroicon-o-star')
                    ->visible(fn (BrandLogo $record): bool => ! $record->is_primary && ! $record->trashed())
                    ->requiresConfirmation()
                    ->action(static function (BrandLogo $record): void {
                        $record->update([
                            'is_primary' => true,
                            'is_active' => true,
                        ]);

                        Notification::make()
                            ->title('Logo utama diperbarui')
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->visible(fn (BrandLogo $record): bool => ! $record->trashed()),
                DeleteAction::make()
                    ->label('Sembunyikan')
                    ->icon('heroicon-o-eye-slash')
                    ->visible(fn (BrandLogo $record): bool => ! $record->trashed())
                    ->modalHeading('Sembunyikan logo?')
                    ->modalDescription('Logo akan disembunyikan sementara dan dapat dipulihkan kapan saja. Berkas gambar tidak dihapus.')
                    ->modalSubmitActionLabel('Sembunyikan'),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (BrandLogo $record): bool => $record->trashed()),
                ForceDeleteAction::make()
                    ->label('Hapus Permanen')
                    ->icon('heroicon-o-trash')
                    ->visible(fn (BrandLogo $record): bool => $record->trashed())
                    ->modalHeading('Hapus permanen?')
                    ->modalDescription('Logo dan berkas gambarnya akan dihapus permanen dan tidak dapat dipulihkan.')
                    ->modalSubmitActionLabel('Hapus Permanen'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Sembunyikan'),
                    RestoreBulkAction::make()->label('Pulihkan'),
                    ForceDeleteBulkAction::make()->label('Hapus Permanen'),
                ]),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBrandLogos::route('/'),
            'create' => Pages\CreateBrandLogo::route('/create'),
            'edit' => Pages\EditBrandLogo::route('/{record}/edit'),
        ];
    }
}
