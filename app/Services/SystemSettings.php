<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Contrast;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Platform settings the admin edits at /admin/settings (table system_settings).
 * Values are cached as a plain array (never PHP objects) and fall back to DEFINITIONS defaults.
 *
 * Where they apply: site_name replaces config('app.name') at boot (AppServiceProvider),
 * support_email is the dashboard Help link, default_timezone is given to new accounts,
 * registration_enabled closes the sign-up page, billing_* and invoice_* set what invoices print and how they look (InvoiceService), and logo/favicon are managed by LogoService/FaviconService.
 */
class SystemSettings
{
    private const CACHE_KEY = 'system_settings.v1';

    /**
     * @var array<string, array{group: string, type: string, label: string, help: ?string, public: bool}>
     */
    public const DEFINITIONS = [
        'site_name' => ['group' => 'general', 'type' => 'string', 'label' => 'Site name', 'help' => 'Shown in page titles, emails and the invitation footer.', 'public' => true],
        'support_email' => ['group' => 'general', 'type' => 'string', 'label' => 'Support email', 'help' => 'Where the Help button in the dashboard sends clients.', 'public' => true],
        'default_timezone' => ['group' => 'general', 'type' => 'string', 'label' => 'Default timezone', 'help' => 'Given to new accounts; each client can change their own.', 'public' => false],
        'logo' => ['group' => 'general', 'type' => 'string', 'label' => 'Logo', 'help' => 'Shown on the website, the dashboard and the login pages. PNG with a transparent background works best, at least 80 px tall.', 'public' => true],
        'favicon' => ['group' => 'general', 'type' => 'string', 'label' => 'Site icon', 'help' => 'Shown in browser tabs, bookmarks and on phone home screens, including invitation pages. Square PNG, at least 512 × 512 px.', 'public' => true],
        'billing_name' => ['group' => 'billing', 'type' => 'string', 'label' => 'Business name on invoices', 'help' => 'Leave empty to use the site name.', 'public' => false],
        'billing_address' => ['group' => 'billing', 'type' => 'string', 'label' => 'Business address', 'help' => 'Printed under the business name on every invoice.', 'public' => false],
        'billing_tax_id' => ['group' => 'billing', 'type' => 'string', 'label' => 'Tax ID (NPWP)', 'help' => 'Optional. Printed on invoices when filled in.', 'public' => false],
        'invoice_title_color' => ['group' => 'invoice', 'type' => 'string', 'label' => 'Title color', 'help' => 'The word "Invoice" at the top of the page.', 'public' => false],
        'invoice_total_color' => ['group' => 'invoice', 'type' => 'string', 'label' => 'Total box color', 'help' => 'Background of the box with the total amount. Its text is white, so pick a dark color.', 'public' => false],
        'invoice_show_logo' => ['group' => 'invoice', 'type' => 'boolean', 'label' => 'Show the logo', 'help' => 'When off, the business name is printed in its place.', 'public' => false],
        'invoice_footer_note' => ['group' => 'invoice', 'type' => 'string', 'label' => 'Closing note', 'help' => 'Printed at the bottom of every invoice. Leave empty for a thank-you line with the site name.', 'public' => false],
        'registration_enabled' => ['group' => 'auth', 'type' => 'boolean', 'label' => 'Allow new registrations', 'help' => 'When off, the sign-up page is closed. Existing accounts can still sign in.', 'public' => false],
    ];

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:60'],
            'support_email' => ['required', 'email', 'max:120'],
            'default_timezone' => ['required', 'timezone:all'],
            'billing_name' => ['nullable', 'string', 'max:120'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'billing_tax_id' => ['nullable', 'string', 'max:40'],
            'invoice_title_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/', self::readableOnWhite(Contrast::LARGE_TEXT, 'This color is too light to read on white paper.')],
            'invoice_total_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/', self::readableOnWhite(Contrast::TEXT, 'White text on this color is hard to read. Pick a darker color.')],
            'invoice_show_logo' => ['boolean'],
            'invoice_footer_note' => ['nullable', 'string', 'max:300'],
            'registration_enabled' => ['boolean'],
        ];
    }

    /**
     * A color that has at least $ratio contrast with white (text on paper, or white text on the color).
     */
    private static function readableOnWhite(float $ratio, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ratio, $message): void {
            if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) && Contrast::ratio('#ffffff', strtolower($value)) < $ratio) {
                $fail(__($message));
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'site_name' => (string) config('app.name'),
            'support_email' => (string) config('mail.from.address'),
            'default_timezone' => 'Asia/Jakarta',
            'logo' => null,
            'favicon' => null,
            'billing_name' => '',
            'billing_address' => '',
            'billing_tax_id' => '',
            'invoice_title_color' => '#8e3a46',
            'invoice_total_color' => '#3a2a2e',
            'invoice_show_logo' => true,
            'invoice_footer_note' => '',
            'registration_enabled' => true,
        ];
    }

    /**
     * Every setting with its typed value.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => SystemSetting::query()
            ->whereIn('key', array_keys(self::DEFINITIONS))
            ->get()
            ->mapWithKeys(fn (SystemSetting $setting): array => [$setting->key => $setting->typedValue()])
            ->all());

        return [...$this->defaults(), ...array_intersect_key($stored, self::DEFINITIONS)];
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function registrationOpen(): bool
    {
        return (bool) $this->get('registration_enabled');
    }

    /**
     * Store validated values (see rules()); only changed keys are written and audited.
     *
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, User $admin, AuditLogger $auditLogger): void
    {
        $current = $this->all();
        $changed = [];

        foreach (self::DEFINITIONS as $key => $definition) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            $value = $definition['type'] === 'boolean' ? (bool) $values[$key] : trim((string) $values[$key]);

            if ($value === $current[$key]) {
                continue;
            }

            SystemSetting::query()->updateOrCreate(['key' => $key], [
                'group' => $definition['group'],
                'type' => $definition['type'],
                'value' => $definition['type'] === 'boolean' ? ($value ? '1' : '0') : $value,
                'is_public' => $definition['public'],
            ]);

            $changed[$key] = ['from' => $current[$key], 'to' => $value];
        }

        Cache::forget(self::CACHE_KEY);

        if ($changed !== []) {
            $auditLogger->record('settings.updated', $admin, null, $changed);
        }
    }
}
