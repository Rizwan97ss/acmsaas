<?php

namespace App\Http\Requests\Central;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * A new tenant: the institute, its subdomain and its first (owner) account.
 */
class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('platform') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => strtolower(trim((string) $this->input('slug')))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'min:3', 'max:30',
                'regex:/^[a-z][a-z0-9-]*[a-z0-9]$/', 'not_regex:/--/',
                Rule::notIn((array) config('multitenancy.reserved_subdomains')),
                Rule::unique('central.tenants', 'slug'),
            ],
            'branches_mode' => ['required', 'in:single,multi'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:190'],
            'owner_password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => __('Use lowercase letters, numbers and single hyphens, starting with a letter.'),
            'slug.not_regex' => __('Use single hyphens only.'),
            'slug.not_in' => __('This subdomain is reserved.'),
        ];
    }

    /**
     * @return array{name: string, slug: string, branches_mode: string, contact_name: string|null, contact_email: string|null, owner_name: string, owner_email: string, owner_password: string}
     */
    public function tenantData(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'slug' => $this->string('slug')->toString(),
            'branches_mode' => $this->string('branches_mode')->toString(),
            'contact_name' => $this->filled('contact_name') ? $this->string('contact_name')->toString() : null,
            'contact_email' => $this->filled('contact_email') ? $this->string('contact_email')->toString() : null,
            'owner_name' => $this->string('owner_name')->toString(),
            'owner_email' => $this->string('owner_email')->toString(),
            'owner_password' => $this->string('owner_password')->toString(),
        ];
    }
}
