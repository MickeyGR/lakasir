<?php

namespace App\Filament\Tenant\Pages;

use App\Filament\Tenant\Resources\Traits\RefreshThePage;
use App\Models\License;
use App\Models\Tenants\About;
use App\Models\Tenants\Profile;
use App\Models\Tenants\Setting;
use App\Models\Tenants\UploadedFile;
use App\Models\Tenants\User;
use App\Services\License\License as LicenseGate;
use App\Services\Tenants\AboutService;
use App\Support\Storage\StoredFileUrl;
use App\Traits\HasTranslatableResource;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\Page;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Pennant\Feature;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class GeneralSetting extends Page implements HasActions, HasForms
{
    use HasTranslatableResource,
        InteractsWithFormActions,
        InteractsWithForms,
        RefreshThePage;

    public static ?string $label = 'General Setting';

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $view = 'filament.tenant.pages.general-setting';

    public static function canAccess(): bool
    {
        return can('access general setting');
    }

    public $about = [
        'shop_location' => '',
        'photo' => '',
    ];

    public $setting = [];

    public $feature = [];

    public $profile = [];

    public $license = [
        'token' => '',
        'plan' => 'free',
    ];

    public function mount(): void
    {
        $about = About::first()?->toArray() ?? $this->about;
        if ($about) {
            $storedPhoto = $about['photo'] ?? null;
            $storedPhoto = is_array($storedPhoto) ? (array_values($storedPhoto)[0] ?? null) : $storedPhoto;
            $about['preview_image'] = $storedPhoto;
            $about['photo_original_name'] = $this->findUploadedFileOriginalName($storedPhoto);
            $about['photo'] = $this->formatExistingFileUploadState($storedPhoto);
            foreach (config('setting.key') as $key) {
                $this->setting[$key] = Setting::get($key);
            }
            $this->about = $about;
        }

        $this->feature = [
            'supplier' => Feature::active('supplier'),
            'purchasing' => Feature::active('purchasing'),
            'receivable' => Feature::active('receivable'),
            'stock-opname' => Feature::active('stock-opname'),
            'voucher' => Feature::active('voucher'),
            'pos-v2' => Feature::active('pos-v2'),
            'product-import' => Feature::active('product-import'),
        ];

        $this->license = [
            'token' => License::token(),
            'plan' => app(LicenseGate::class)->plan(),
        ];

        $user = auth()->user();
        $profile = $user->profile;

        $this->profile = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $profile?->phone,
            'address' => $profile?->address,
            'locale' => $profile?->locale,
            'timezone' => $profile?->timezone,
            'photo' => $this->formatExistingFileUploadState($profile?->photo),
            'photo_original_name' => $this->findUploadedFileOriginalName($profile?->photo),
            'default_company_id' => $user->default_company_id,
        ];
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Tabs::make('Tabs')
                ->tabs([
                    Tabs\Tab::make('About')
                        ->statePath('about')
                        ->translateLabel()
                        ->schema(About::form()),
                    Tabs\Tab::make('App')
                        ->statePath('setting')
                        ->translateLabel()
                        ->schema([
                            Select::make('currency')
                                ->options([
                                    'IDR' => 'IDR',
                                    'MXN' => 'MXN',
                                    'USD' => 'USD',
                                    'NIO' => 'NIO',
                                ])
                                ->translateLabel(),
                            Select::make('minimum_stock_nofication')
                                ->options([
                                    0 => 0,
                                    5 => 5,
                                    10 => 10,
                                    20 => 20,
                                    50 => 50,
                                ])
                                ->translateLabel(),
                            TextInput::make('storefront_public_base_url')
                                ->label('Storefront public base URL')
                                ->placeholder('https://midominio.com')
                                ->helperText('Absolute storefront URL used to build public product links for Meta catalog feeds.')
                                ->url()
                                ->translateLabel(),
                            TextInput::make('default_tax')
                                ->numeric()
                                ->suffix('%')
                                ->translateLabel(),
                            Select::make('cash_drawer_enabled')
                                ->label(__('Cash drawer'))
                                ->visible(can('enable cash drawer'))
                                ->options([
                                    false => __('Inactive'),
                                    true => __('Active'),
                                ])
                                ->translateLabel(),
                            Actions::make([
                                Action::make('Save')
                                    ->translateLabel()
                                    ->requiresConfirmation()
                                    ->action('saveApp'),
                            ]),
                        ]),
                    Tabs\Tab::make('Feature')
                        ->statePath('feature')
                        ->visible(can('access feature flag'))
                        ->translateLabel()
                        ->schema([
                            Section::make([
                                Checkbox::make('supplier')->inline(),
                                Checkbox::make('purchasing')->inline(),
                                Checkbox::make('receivable')->inline(),
                                Checkbox::make('stock-opname')->inline(),
                                Checkbox::make('voucher')->inline(),
                                Checkbox::make('pos-v2')->label('POS V2')->inline(),
                                Checkbox::make('product-import')->inline(),
                            ]),
                            Actions::make([
                                Action::make('Save')
                                    ->translateLabel()
                                    ->requiresConfirmation()
                                    ->action('saveFeature'),
                            ]),
                        ]),
                    Tabs\Tab::make('License')
                        ->statePath('license')
                        ->visible(can('access general setting'))
                        ->translateLabel()
                        ->schema([
                            Textarea::make('token')
                                ->label(__('License key'))
                                ->rows(4)
                                ->helperText(__('Plan').': '.$this->license['plan']),
                            Actions::make([
                                Action::make('Save')
                                    ->translateLabel()
                                    ->requiresConfirmation()
                                    ->action('saveLicense'),
                            ]),
                        ]),
                    Tabs\Tab::make('Profile')
                        ->statePath('profile')
                        ->translateLabel()
                        ->schema([
                            Select::make('default_company_id')
                                ->label(__('Default shop'))
                                ->placeholder(__('First shop'))
                                ->helperText(__('The shop entered after signing in.'))
                                ->options(fn (): array => auth()->user()
                                    ->companies()
                                    ->where('enabled', true)
                                    ->orderBy('name')
                                    ->pluck('name', 'companies.id')
                                    ->all()),
                            ...Profile::form(),
                        ]),
                ]),
        ]);
    }

    public function saveLicense(LicenseGate $license): void
    {
        $token = trim((string) $this->license['token']);

        $license->store($token);

        if ($token !== '' && ! $license->licensed()) {
            Notification::make()
                ->title(__('Invalid license key'))
                ->danger()
                ->send();
        } else {
            Notification::make()
                ->title(__('Success'))
                ->success()
                ->send();
        }

        $this->mount();
    }

    public function saveApp(): void
    {
        $this->validate([
            'setting.storefront_public_base_url' => ['nullable', 'url'],
        ]);

        foreach ($this->setting as $key => $value) {
            if ($key === 'cash_drawer_enabled' && ! can('enable cash drawer')) {
                continue;
            }

            Setting::set($key, $value);
        }

        Notification::make()
            ->title(__('Success'))
            ->success()
            ->send();

        $this->mount();
    }

    /**
     * Store a TemporaryUploadedFile on the tmp disk and create an UploadedFile record.
     * Returns the UploadedFile ID for use with the ID-based lookup flow.
     */
    private function storeAsUploadedFile(TemporaryUploadedFile $image): int
    {
        $tmpDisk = config('filesystems.tmp_disk');
        $filename = $image->getFilename();

        $image->storePubliclyAs('', $filename, $tmpDisk);

        $fullUrl = Storage::disk($tmpDisk)->url($filename);

        $uploadedFile = UploadedFile::create([
            'name' => $filename,
            'original_name' => $image->getClientOriginalName(),
            'url' => $fullUrl,
            'mime_type' => $image->getMimeType(),
            'extension' => $image->extension(),
            'size' => $image->getSize(),
            'relative_path' => $filename,
            'path' => '',
            'disk' => $tmpDisk,
        ]);

        return $uploadedFile->id;
    }

    public function saveAbout(AboutService $aboutService): void
    {
        $this->validate([
            'about.shop_name' => ['required'],
            'about.business_type' => ['required'],
            'about.shop_location' => ['required'],
        ]);

        $photoState = $this->about['photo'] ?? null;
        $firstPhoto = is_array($photoState) ? (array_values($photoState)[0] ?? null) : $photoState;

        if ($firstPhoto instanceof TemporaryUploadedFile) {
            $this->about['uploaded_file_id'] = $this->storeAsUploadedFile($firstPhoto);
            $this->about['photo'] = null;
        } elseif (blank($firstPhoto) && filled($this->about['photo_original_name'] ?? null)) {
            $this->about['uploaded_file_id'] = null;
        }

        $aboutService->createOrUpdate($this->about);

        Notification::make()
            ->title(__('Success'))
            ->success()
            ->send();

        $this->mount();
    }

    public function saveFeature(): void
    {
        if (can('access feature flag')) {
            foreach ($this->feature as $name => $value) {
                if ($value) {
                    Feature::activate($name);
                } else {
                    Feature::deactivate($name);
                }
            }

            Notification::make()
                ->title(__('Success'))
                ->success()
                ->send();

            $this->mount();
        }
    }

    public function saveProfile(): void
    {
        $this->validate([
            'profile.name' => ['nullable', 'string', 'max:255'],
            'profile.email' => ['required', 'email', 'unique:users,email,'.auth()->id()],
            'profile.timezone' => ['required'],
            'profile.locale' => ['required'],
            'profile.default_company_id' => [
                'nullable',
                Rule::in(auth()->user()->companies()->pluck('companies.id')->all()),
            ],
            'profile.password' => ['nullable', 'confirmed', Password::default()],
        ]);

        $data = $this->profile;
        $password = $data['password'] ?? null;
        $photo = $data['photo'] ?? null;
        $photo = is_array($photo) ? (array_values($photo)[0] ?? null) : $photo;
        $defaultCompanyId = filled($data['default_company_id'] ?? null)
            ? (int) $data['default_company_id']
            : null;

        unset($data['password'], $data['password_confirmation'], $data['photo'], $data['photo_original_name'], $data['default_company_id']);

        $uploadedFileId = $photo instanceof TemporaryUploadedFile
            ? $this->storeAsUploadedFile($photo)
            : null;

        /** @var User $user */
        $user = auth()->user();

        DB::transaction(function () use ($user, $data, $password, $photo, $uploadedFileId, $defaultCompanyId) {
            $user->fill(Arr::only($data, ['name', 'email']));
            $user->default_company_id = $defaultCompanyId;
            if (filled($password)) {
                $user->password = Hash::make($password);
            }
            $user->save();

            /** @var Profile $profile */
            $profile = $user->profile()->updateOrCreate([], Arr::except($data, ['name', 'email']));

            if (! feature('edit-profile')) {
                return;
            }

            $tmpFile = $uploadedFileId ? UploadedFile::find($uploadedFileId) : null;

            if ($tmpFile) {
                if ($tmpFile->relative_path !== $profile->photo) {
                    $profile->update([
                        'photo' => $tmpFile->moveToPublic('profile', $profile->photo ?: null),
                    ]);
                }
            } elseif ($photo === null && $profile->photo) {
                $this->deletePhoto($profile);
            }
        });

        $user->unsetRelation('profile');

        Notification::make()
            ->title(__('Success'))
            ->success()
            ->send();

        $this->mount();
    }

    private function formatExistingFileUploadState(?string $photo): array
    {
        $path = StoredFileUrl::extractPublicPath($photo);

        if (blank($path)) {
            return [];
        }

        return [
            (string) Str::uuid() => $path,
        ];
    }

    private function findUploadedFileOriginalName(?string $photo): ?string
    {
        if (blank($photo) || StoredFileUrl::isTemporaryUploadPath($photo)) {
            return null;
        }

        return UploadedFile::query()
            ->where(function ($query) use ($photo) {
                $query->where('relative_path', $photo)->orWhere('url', $photo);
            })
            ->value('original_name');
    }

    private function deletePhoto(Profile $profile): void
    {
        $tmpFile = UploadedFile::where('relative_path', $profile->photo)->first()
            ?? UploadedFile::where('url', $profile->photo)->first();

        if ($tmpFile) {
            $tmpFile->deleteFromPublic('profile');
        } else {
            $disk = Storage::disk(config('filesystems.upload_disk'));
            if ($disk->exists($profile->photo)) {
                $disk->delete($profile->photo);
            }
        }

        $profile->update(['photo' => null]);
    }
}
