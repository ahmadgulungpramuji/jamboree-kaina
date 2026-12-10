<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\ResolveInvitationSchool;
use App\Enums\CommunicationChannel;
use App\Enums\InvitationStatus;
use App\Enums\SeedingPot;
use App\Filament\Resources\InvitationResource\Pages;
use App\Filament\Resources\InvitationResource\RelationManagers\LogsRelationManager;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\MessageTemplate;
use App\Services\WhatsAppLinkBuilder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class InvitationResource extends Resource
{
    protected static ?string $model = Invitation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Undangan Jalur Prestasi';

    protected static ?string $modelLabel = 'Undangan Sekolah';

    protected static ?string $pluralModelLabel = 'Daftar Undangan Jalur Prestasi';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['registration.teams', 'school.users']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Undangan')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('tournament_id')
                                ->relationship('tournament', 'name')
                                ->label('Turnamen')
                                ->required(),
                            Select::make('school_jenis_filter')
                                ->label('Filter Jenjang Sekolah')
                                ->options([
                                    '' => 'Semua Jenjang',
                                    'SD' => 'SD',
                                    'SMP' => 'SMP',
                                    'SMA' => 'SMA',
                                ])
                                ->default('')
                                ->live()
                                ->dehydrated(false)
                                ->helperText('Menyaring hasil pencarian API Kemendikbud, sama seperti di LOI.'),
                            Select::make('school_id')
                                ->label('Sekolah Tujuan')
                                ->searchable()
                                ->required()
                                ->placeholder('Ketik minimal 3 huruf nama sekolah atau NPSN...')
                                ->helperText('Sama seperti pencarian LOI: data dari API Kemendikbud digabung database sekolah lokal. Sekolah yang baru dari API akan dibuat otomatis saat undangan disimpan.')
                                ->getSearchResultsUsing(fn (string $search, Get $get): array => app(ResolveInvitationSchool::class)->search(
                                    $search,
                                    filled($jenis = $get('school_jenis_filter')) ? (string) $jenis : null,
                                ))
                                ->getOptionLabelUsing(fn (mixed $value): ?string => app(ResolveInvitationSchool::class)->optionLabel(
                                    is_string($value) || is_int($value) ? $value : null,
                                ))
                                ->getOptionLabelsUsing(fn (array $values): array => app(ResolveInvitationSchool::class)->optionLabels($values)),
                            TextInput::make('letter_number')
                                ->label('Nomor Surat Resmi')
                                ->placeholder('001/BJKI-IND/XI/2026')
                                ->required(),
                            Select::make('suggested_pot')
                                ->label('Pot Rekomendasi (Seeding)')
                                ->options([
                                    SeedingPot::POT_1->value => SeedingPot::POT_1->label(),
                                    SeedingPot::POT_2->value => SeedingPot::POT_2->label(),
                                    SeedingPot::POT_3->value => SeedingPot::POT_3->label(),
                                ])
                                ->default(SeedingPot::POT_2->value),
                            Select::make('status')
                                ->label('Status Undangan')
                                ->options([
                                    InvitationStatus::DRAFT->value => InvitationStatus::DRAFT->label(),
                                    InvitationStatus::SENT->value => InvitationStatus::SENT->label(),
                                    InvitationStatus::OPENED->value => InvitationStatus::OPENED->label(),
                                    InvitationStatus::CONFIRMED->value => InvitationStatus::CONFIRMED->label(),
                                    InvitationStatus::DECLINED->value => InvitationStatus::DECLINED->label(),
                                    InvitationStatus::EXPIRED->value => InvitationStatus::EXPIRED->label(),
                                ])
                                ->default(InvitationStatus::SENT->value)
                                ->required(),
                            Toggle::make('is_seeded')
                                ->label('Tim Jalur Prestasi (Seeded Team)')
                                ->default(true),
                            Toggle::make('second_team_invited')
                                ->label('Tim B (Tim Kedua) Ikut Undangan')
                                ->helperText('Jika nonaktif, Tim B di kategori yang sama otomatis masuk jalur umum.')
                                ->default(false),
                            Select::make('invited_category_ids')
                                ->label('Kategori yang Diundang')
                                ->multiple()
                                ->options(fn (): array => Category::query()->get()->pluck('display_name', 'id')->all())
                                ->helperText('Kosongkan jika seluruh kategori yang dipilih sekolah dianggap undangan.')
                                ->columnSpanFull(),
                            DateTimePicker::make('sent_at')
                                ->label('Waktu Terkirim'),
                            DateTimePicker::make('responded_at')
                                ->label('Waktu Respon / Dibuka'),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('school.name')
                    ->label('Nama Sekolah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('school.city')
                    ->label('Kota')
                    ->sortable(),
                TextColumn::make('school.region_group')
                    ->label('Wilayah')
                    ->badge()
                    ->sortable(),
                TextColumn::make('letter_number')
                    ->label('No. Surat')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('linked_accounts')
                    ->label('Akun Pendaftar')
                    ->state(function (Invitation $record): string {
                        $accounts = $record->school->users->pluck('email');

                        return $accounts->isEmpty() ? 'Belum ada akun' : $accounts->implode(', ');
                    })
                    ->placeholder('Belum ada akun')
                    ->toggleable(),
                TextColumn::make('registration.status')
                    ->label('Status Pendaftaran')
                    ->badge()
                    ->placeholder('Belum ada'),
                TextColumn::make('registration.teams_count')
                    ->label('Jml Tim')
                    ->state(fn (Invitation $record): int => $record->registration?->teams->count() ?? 0)
                    ->alignCenter(),
                TextColumn::make('suggested_pot')
                    ->label('Pot Seeding')
                    ->badge(),
                TextColumn::make('sent_at')
                    ->label('Tgl Kirim')
                    ->dateTime('d M Y H:i')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        InvitationStatus::DRAFT->value => InvitationStatus::DRAFT->label(),
                        InvitationStatus::SENT->value => InvitationStatus::SENT->label(),
                        InvitationStatus::OPENED->value => InvitationStatus::OPENED->label(),
                        InvitationStatus::CONFIRMED->value => InvitationStatus::CONFIRMED->label(),
                        InvitationStatus::DECLINED->value => InvitationStatus::DECLINED->label(),
                    ]),
                SelectFilter::make('suggested_pot')
                    ->label('Filter Pot')
                    ->options([
                        SeedingPot::POT_1->value => SeedingPot::POT_1->label(),
                        SeedingPot::POT_2->value => SeedingPot::POT_2->label(),
                        SeedingPot::POT_3->value => SeedingPot::POT_3->label(),
                    ]),
            ])
            ->actions([
                Action::make('whatsapp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->form([
                        Select::make('template_id')
                            ->label('Template Pesan WhatsApp')
                            ->options(fn () => MessageTemplate::query()->where('channel', CommunicationChannel::WA)->pluck('title', 'id'))
                            ->default(fn () => MessageTemplate::query()->where('key', 'wa_coach_initial')->value('id'))
                            ->required(),
                        TextInput::make('phone')
                            ->label('Nomor WhatsApp Penerima')
                            ->default(fn (Invitation $record) => $record->school->phone)
                            ->tel()
                            ->required(),
                    ])
                    ->action(function (Invitation $record, array $data): void {
                        $template = MessageTemplate::query()->find($data['template_id']);
                        if (! $template) {
                            return;
                        }

                        $waBuilder = app(WhatsAppLinkBuilder::class);
                        $link = $waBuilder->build($record, $template, (string) $data['phone']);

                        if ($link) {
                            // Automatically record follow-up log
                            $record->logs()->create([
                                'user_id' => auth()->id() ?? 1,
                                'channel' => CommunicationChannel::WA,
                                'note' => "Follow-up pesan WhatsApp menggunakan template: {$template->title}",
                                'followed_up_at' => now(),
                            ]);

                            // Mark as sent if draft
                            if ($record->status === InvitationStatus::DRAFT) {
                                $record->update([
                                    'status' => InvitationStatus::SENT,
                                    'sent_at' => now(),
                                ]);
                            }

                            Notification::make()
                                ->title('Membuka WhatsApp')
                                ->success()
                                ->send();

                            redirect()->away($link);
                        }
                    }),
                Action::make('magicLink')
                    ->label('Buka Tautan')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Invitation $record) => $record->magic_link_url)
                    ->openUrlInNewTab(),
                Action::make('pdf')
                    ->label('Unduh PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->url(fn (Invitation $record) => route('invitations.pdf', ['token' => $record->token]))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvitations::route('/'),
            'create' => Pages\CreateInvitation::route('/create'),
            'edit' => Pages\EditInvitation::route('/{record}/edit'),
        ];
    }
}
