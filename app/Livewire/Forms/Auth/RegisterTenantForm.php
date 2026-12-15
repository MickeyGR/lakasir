<?php

namespace App\Livewire\Forms\Auth;

use App\Services\RegisterTenant;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

/**
 * @property-read Form $form
 */
#[Layout('livewire.components.layouts.guest')]
class RegisterTenantForm extends Component implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Wizard::make([
                    Wizard\Step::make(__('Owner\'s Account'))
                        ->schema([
                            TextInput::make('full_name')
                                ->label(__('Full Name'))
                                ->string()
                                ->required(),
                            TextInput::make('email')
                                ->label(__('Email'))
                                ->email()
                                ->rules('unique:users,email')
                                ->required(),
                            TextInput::make('password')
                                ->password()
                                ->required()
                                ->rules(['confirmed', Password::defaults()]),
                            TextInput::make('password_confirmation')
                                ->label(__('Password Confirmation'))
                                ->password(),
                        ])
                        ->columns(1)
                        ->icon('heroicon-o-user'),
                    Wizard\Step::make(__('Shop Detail'))
                        ->schema([
                            TextInput::make('shop_name')
                                ->label(__('Shop Name'))
                                ->string()
                                ->required(),
                            TextInput::make('shop_location')
                                ->label(__('Shop Location'))
                                ->string(),
                            Select::make('business_type')
                                ->label(__('Business Type'))
                                ->options([
                                    'retail' => __('Retail'),
                                    'wholesale' => __('Wholesale'),
                                    'fnb' => __('F&B'),
                                    'fashion' => __('Fashion'),
                                    'pharmacy' => __('Pharmacy'),
                                    'other' => __('Other'),
                                ])
                                ->live()
                                ->required(),
                            TextInput::make('other_business_type')
                                ->label('Lainnya')
                                ->visible(fn (Get $get): bool => $get('business_type') == 'other')
                                ->required(fn (Get $get): bool => $get('business_type') == 'other')
                                ->string(),
                        ])
                        ->icon('heroicon-o-shopping-bag'),
                    Wizard\Step::make(__('Shop Domain'))
                        ->schema([
                            TextInput::make('domain')
                                ->label('Domain')
                                ->rules(['required', 'string', 'max:63', 'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/i'])
                                ->suffix('.'.$this->centralDomain()),
                        ])
                        ->icon('heroicon-o-globe-alt'),
                ])
                    ->nextAction(fn (Action $action) => $action->extraAttributes([
                        'class' => 'register-wizard-next',
                    ]))
                    ->previousAction(fn (Action $action) => $action->extraAttributes([
                        'class' => 'register-wizard-previous',
                    ]))
                    ->submitAction(new HtmlString(
                        Blade::render(<<<'BLADE'
                                    <button
                                        type="button"
                                        wire:click="create"
                                        wire:loading.attr="disabled"
                                        wire:target="create"
                                        class="register-wizard-submit"
                                    >
                                        <span wire:loading.remove wire:target="create">
                                            Submit
                                        </span>
                                        <span wire:loading wire:target="create">
                                            Creating store...
                                        </span>
                                    </button>
                                  BLADE))),
            ])
            ->statePath('data');
    }

    public function create(RegisterTenant $registerTenant): void
    {
        $data = $this->form->getState();
        $data = array_merge($data, [
            'name' => strtolower($data['domain']),
            'domain' => strtolower($data['domain'].'.'.$this->centralDomain()),
        ]);

        try {
            $tenant = $registerTenant->create($data);
        } catch (ValidationException $e) {
            $messages = [];

            foreach ($e->errors() as $field => $fieldMessages) {
                $messages[str_starts_with($field, 'data.') ? $field : 'data.'.$field] = $fieldMessages;
            }

            throw ValidationException::withMessages($messages);
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'data.domain' => ['Tenant could not be created right now. Please try another domain or contact support if this store already exists.'],
            ]);
        }

        $securedDomain = 'https://'.$tenant->domain;

        redirect()->to($securedDomain, secure: true);
    }

    private function centralDomain(): string
    {
        $configured = config('app.central_domain');

        if (filled($configured)) {
            return trim((string) $configured, '.');
        }

        return parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
    }

    public function render()
    {
        return view('livewire.forms.auth.register');
    }
}
