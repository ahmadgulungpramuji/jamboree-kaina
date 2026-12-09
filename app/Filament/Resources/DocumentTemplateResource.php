<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\DocumentTemplateResource\Pages;
use App\Models\DocumentTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DocumentTemplateResource extends Resource
{
    protected static ?string $model = DocumentTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Template Dokumen';

    protected static ?string $modelLabel = 'Template Dokumen';

    protected static ?string $pluralModelLabel = 'Daftar Template Dokumen';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Template Surat & Dokumen')
                    ->description('Dilarang merender Blade/kode eksternal. Gunakan placeholder daftar putih seperti {{nama_sekolah}}, {{tenggat_loi}}.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('key')
                                ->label('Kunci Template (Key Unik)')
                                ->required()
                                ->unique(DocumentTemplate::class, 'key', ignoreRecord: true)
                                ->helperText('Contoh: invitation_letter, loi_letter, roster_pdf'),
                            TextInput::make('title')
                                ->label('Judul Template')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('signer_name')
                                ->label('Nama Penanda Tangan')
                                ->placeholder('Ketua Panitia Pelaksana'),
                            TextInput::make('signer_title')
                                ->label('Jabatan Penanda Tangan')
                                ->placeholder('Ketua Panitia'),
                            Toggle::make('is_active')
                                ->label('Status Aktif')
                                ->default(true),
                        ]),
                        Grid::make(2)->schema([
                            FileUpload::make('letterhead_path')
                                ->label('Gambar Kop Surat')
                                ->disk('public')
                                ->directory('document-templates/letterheads')
                                ->image()
                                ->maxSize(2048)
                                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                ->helperText('Opsional. Gambar kop surat di bagian atas PDF (PNG/JPG/WEBP, maks. 2 MB).'),
                            FileUpload::make('signature_path')
                                ->label('Gambar Tanda Tangan / Stempel')
                                ->disk('public')
                                ->directory('document-templates/signatures')
                                ->image()
                                ->maxSize(2048)
                                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                ->helperText('Opsional. Gambar tanda tangan/stempel panitia untuk PDF (PNG/JPG/WEBP, maks. 2 MB).'),
                        ]),
                        Textarea::make('body')
                            ->label('Isi Dokumen')
                            ->rows(10)
                            ->required()
                            ->helperText('Placeholder yang didukung: {{nama_sekolah}}, {{kota_sekolah}}, {{nomor_surat}}, {{tenggat_loi}}, {{tenggat_roster}}'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label('Kunci')
                    ->badge()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('signer_name')
                    ->label('Penanda Tangan'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocumentTemplates::route('/'),
            'create' => Pages\CreateDocumentTemplate::route('/create'),
            'edit' => Pages\EditDocumentTemplate::route('/{record}/edit'),
        ];
    }
}
