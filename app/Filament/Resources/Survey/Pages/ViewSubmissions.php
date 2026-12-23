<?php

namespace App\Filament\Resources\Survey\Pages;

use App\Filament\Resources\Survey\SurveyResource;
use App\Models\JawabanResponden;
use App\Models\Survey;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViewSubmissions extends Page implements HasSchemas, HasTable
{
    use InteractsWithSchemas;
    use InteractsWithTable;

    protected static string $resource = SurveyResource::class;

    protected string $view = 'filament.resources.survey.pages.view-submissions';

    protected static ?string $title = 'Jawaban Responden';

    public Survey $record;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('qrCode')
                ->label('QR Code')
                ->icon('heroicon-o-qr-code')
                ->color('gray')
                ->modalHeading(fn () => "QR Code: {$this->record->title}")
                ->modalDescription('Scan atau cetak QR Code ini untuk memudahkan responden membuka formulir.')
                ->modalWidth('md')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup')
                ->modalContent(fn () => view('filament.resources.survey.modals.qr-code', [
                    'survey' => $this->record,
                ])),
            Action::make('printRecap')
                ->label('Cetak Rekap (TTD)')
                ->icon('heroicon-o-printer')
                ->color(Color::Sky)
                ->url(fn () => route('survey.print-recap', $this->record))
                ->openUrlInNewTab(),
        ];
    }

    public function schema(Schema $schema): Schema
    {
        return $schema
            ->record($this->record)
            ->components([
                Section::make('Ringkasan Survei')
                    ->description('Informasi utama mengenai status pengisian survei.')
                    ->schema([
                        TextEntry::make('jawaban_respondens_count')
                            ->label('Total Jawaban')
                            ->state(fn () => $this->record->jawabanRespondens()->count())
                            ->weight(FontWeight::Bold)
                            ->color(Color::Sky)
                            ->icon('heroicon-m-chat-bubble-bottom-center-text'),

                        TextEntry::make('mode')
                            ->label('Mode Sistem')
                            ->badge()
                            ->color(Color::Sky),

                        TextEntry::make('public_url')
                            ->label('Link Akses')
                            ->state(fn () => $this->record->getPublicUrl())
                            ->copyable()
                            ->copyMessage('Link survei disalin ke clipboard!')
                            ->suffixAction(
                                Action::make('open_link')
                                    ->label('Buka')
                                    ->icon('heroicon-m-arrow-top-right-on-square')
                                    ->url(fn () => $this->record->getPublicUrl())
                                    ->openUrlInNewTab()
                                    ->color(Color::Sky)
                            )
                            ->icon('heroicon-m-link'),
                    ])
                    ->columns(3),
            ]);
    }

    public function table(Table $table): Table
    {
        $hasSignatureField = in_array('signaturepad', $this->record->getParsedSchema()['types'] ?? [], true);

        return $table
            ->query(JawabanResponden::query()->where('survey_id', $this->record->id)->with('user'))
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('responden_name')
                    ->label('Responden')
                    ->getStateUsing(function (JawabanResponden $record): string {
                        if ($record->user) {
                            return $record->user->name;
                        }

                        return $record->payload['nama_lengkap']
                            ?? $record->payload['nama']
                            ?? $record->payload['nama_peserta']
                            ?? $record->payload['nama_kk']
                            ?? 'Anonim';
                    })
                    ->description(fn (JawabanResponden $record): ?string => $record->payload['instansi'] ?? $record->payload['nama_opd'] ?? null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->whereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%"))
                                ->orWhere('payload->nama', 'like', "%{$search}%")
                                ->orWhere('payload->nama_lengkap', 'like', "%{$search}%")
                                ->orWhere('payload->instansi', 'like', "%{$search}%")
                                ->orWhere('payload->nama_opd', 'like', "%{$search}%");
                        });
                    })
                    ->weight(FontWeight::Bold),
                ViewColumn::make('signature_preview')
                    ->label('Tanda Tangan')
                    ->view('filament.components.signature-thumbnail')
                    ->visible($hasSignatureField),
                TextColumn::make('submitted_at')
                    ->label('Waktu Submit')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('metadata.ip')
                    ->label('IP Address')
                    ->fontFamily('mono')
                    ->color('gray'),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                Filter::make('submitted_at')
                    ->label('Filter Tanggal')
                    ->form([
                        DatePicker::make('submitted_from')
                            ->label('Dari Tanggal'),
                        DatePicker::make('submitted_until')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['submitted_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('submitted_at', '>=', $date),
                            )
                            ->when(
                                $data['submitted_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('submitted_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Action::make('receipt')
                    ->label('Tanda Terima')
                    ->icon('heroicon-o-document-text')
                    ->color(Color::Sky)
                    ->url(fn (JawabanResponden $record) => route('survey.receipt', [$this->record, $record]))
                    ->openUrlInNewTab(),
                ViewAction::make()
                    ->label('Lihat Jawaban')
                    ->modalHeading('Detail Jawaban Lengkap')
                    ->infolist([
                        Section::make('Data Responden')
                            ->schema([
                                TextEntry::make('responden_display')
                                    ->label('Nama')
                                    ->getStateUsing(fn (JawabanResponden $record): string => $record->user?->name
                                        ?? $record->payload['nama_lengkap']
                                        ?? $record->payload['nama']
                                        ?? $record->payload['nama_peserta']
                                        ?? 'Anonim'),
                                TextEntry::make('submitted_at')->label('Waktu Submit')->dateTime('d M Y H:i:s'),
                                TextEntry::make('metadata.ip')->label('IP Metadata'),
                            ])->columns(3),
                        Section::make('Isi Kuesioner')
                            ->schema([
                                ViewEntry::make('payload_preview')
                                    ->hiddenLabel()
                                    ->view('filament.components.submission-payload-preview'),
                            ]),
                    ]),
            ]);
    }
}
