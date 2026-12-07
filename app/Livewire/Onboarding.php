<?php

namespace App\Livewire;

use App\Actions\Auth\ChangePhone;
use App\Actions\Auth\CompleteOnboarding;
use App\Enums\OtpPurpose;
use App\Exceptions\AuthFlowException;
use App\Exceptions\OtpException;
use App\Models\User;
use App\Rules\GeorgianMobile;
use App\Services\Auth\PhoneOtp;
use App\Support\GeorgianPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * First sign-in: first and last name, a phone to verify when the account has none,
 * and an email when the account has none (phone sign-ups).
 */
class Onboarding extends Component
{
    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $code = '';

    public string $step = 'form';

    #[Locked]
    public ?string $pendingPhone = null;

    public int $resendIn = 0;

    public ?string $devCode = null;

    public function mount(): void
    {
        [$first, $last] = array_pad(explode(' ', trim((string) $this->user()->name), 2), 2, '');
        $this->firstName = $first;
        $this->lastName = trim($last);
    }

    /** Phone sign-ups have no email yet; Google accounts already do. */
    public function needsEmail(): bool
    {
        return blank($this->user()->email);
    }

    /** Google accounts have no verified phone yet; phone sign-ups already do. */
    public function needsPhone(): bool
    {
        return ! $this->user()->hasVerifiedPhone();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            ...$this->profileRules(),
            'phone' => $this->needsPhone()
                ? ['required', 'string', 'max:32', new GeorgianMobile]
                : ['exclude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'firstName' => __('auth.onboarding.first_name'),
            'lastName' => __('auth.onboarding.last_name'),
            'email' => __('auth.onboarding.email'),
            'phone' => __('auth.onboarding.phone'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return ['email.unique' => __('auth.onboarding.email_taken')];
    }

    public function save(PhoneOtp $otp, CompleteOnboarding $onboarding): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate();

        if (! $this->needsPhone()) {
            $this->finish($onboarding, $data);

            return;
        }

        $phone = (string) GeorgianPhone::normalize($data['phone']);

        if (User::query()->where('phone', $phone)->whereKeyNot($this->user()->id)->exists()) {
            $this->addError('phone', __('auth.phone.taken'));

            return;
        }

        $this->deliver($otp, $phone);
    }

    public function resend(PhoneOtp $otp): void
    {
        if ($this->pendingPhone !== null) {
            $this->resetErrorBag();
            $this->deliver($otp, $this->pendingPhone);
        }
    }

    public function confirm(PhoneOtp $otp, ChangePhone $changePhone, CompleteOnboarding $onboarding): void
    {
        $this->resetErrorBag();

        if ($this->pendingPhone === null) {
            $this->step = 'form';

            return;
        }

        $this->email = mb_strtolower(trim($this->email));

        try {
            $data = $this->validate($this->profileRules());
        } catch (ValidationException $exception) {
            $this->step = 'form';

            throw $exception;
        }

        try {
            $otp->verify($this->pendingPhone, OtpPurpose::ChangePhone, $this->code, request()->ip());
            $changePhone->handle($this->user(), $this->pendingPhone);
        } catch (OtpException $exception) {
            $this->addError('code', $exception->userMessage());

            if (in_array($exception->error->value, ['expired', 'too_many_attempts'], true)) {
                $this->code = '';
            }

            return;
        } catch (AuthFlowException $exception) {
            $this->addError('code', $exception->userMessage());

            return;
        }

        $this->finish($onboarding, $data);
    }

    public function skip(CompleteOnboarding $onboarding): void
    {
        if (! $this->needsPhone()) {
            return;
        }

        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate($this->profileRules());
        $this->finish($onboarding, $data);
    }

    public function cancel(): void
    {
        $this->reset(['code', 'step', 'pendingPhone', 'resendIn', 'devCode']);
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.onboarding', [
            'needsEmail' => $this->needsEmail(),
            'needsPhone' => $this->needsPhone(),
            'pendingFormatted' => GeorgianPhone::format($this->pendingPhone),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function finish(CompleteOnboarding $onboarding, array $data): void
    {
        $onboarding->handle(
            $this->user(),
            trim((string) $data['firstName']).' '.trim((string) $data['lastName']),
            isset($data['email']) ? mb_strtolower(trim((string) $data['email'])) : null,
        );

        session()->flash('status', __('auth.onboarding.done'));
        $this->redirect(session()->pull('url.intended', localized_route('home')));
    }

    private function deliver(PhoneOtp $otp, string $phone): void
    {
        try {
            $sent = $otp->send($phone, OtpPurpose::ChangePhone, request()->ip(), $this->user());
        } catch (OtpException $exception) {
            $this->addError($this->step === 'code' ? 'code' : 'phone', $exception->userMessage());
            $this->resendIn = $exception->retryAfter;

            return;
        }

        $this->pendingPhone = $phone;
        $this->step = 'code';
        $this->code = '';
        $this->resendIn = $sent->resendAfter;
        $this->devCode = $sent->revealedCode;
    }

    /**
     * @return array<string, mixed>
     */
    private function profileRules(): array
    {
        return [
            'firstName' => ['required', 'string', 'min:2', 'max:40'],
            'lastName' => ['required', 'string', 'min:2', 'max:40'],
            'email' => $this->needsEmail()
                ? ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($this->user()->getKey())->whereNull('deleted_at')]
                : ['exclude'],
        ];
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
