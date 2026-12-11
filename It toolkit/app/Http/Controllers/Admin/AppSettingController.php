<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AppSettingRequest;
use App\Models\AppSetting;
use App\Models\Company;
use App\Support\AuditLogger;
use App\Support\ToolkitRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class AppSettingController extends Controller
{
    /**
     * Tampilkan form konfigurasi portable perusahaan & sistem (4 kelompok).
     */
    public function edit(ToolkitRegistry $registry): View
    {
        return view('admin.settings', [
            'profile' => $registry->companyProfile(),
            'itam' => $registry->itamStatus(),
            'timezones' => AppSetting::TIMEZONES,
            'currencies' => AppSetting::CURRENCIES,
            'dateFormats' => AppSetting::DATE_FORMATS,
        ]);
    }

    /**
     * Simpan perubahan pengaturan perusahaan & catat diff ke Audit Log.
     */
    public function update(AppSettingRequest $request, ToolkitRegistry $registry, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();
        $profileBefore = $registry->companyProfile();
        $profileBefore['itam_url'] = $registry->itamStatus()['url'];

        $changes = [];

        foreach (array_keys(AppSetting::LABELS) as $key) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }

            $newValue = $validated[$key];
            $oldValue = $profileBefore[$key] ?? null;

            AppSetting::setValue($key, $newValue);

            if ($oldValue !== $newValue) {
                $changes[AppSetting::LABELS[$key]] = [
                    'from' => $oldValue ?? '(kosong)',
                    'to' => $newValue ?? '(kosong)',
                ];
            }
        }

        // Sinkronkan profil perusahaan ke tabel bersama `companies` (dan `settings` Snipe-IT jika ada)
        $company = Company::query()->first();
        $companyPayload = [];
        if (array_key_exists('company_name', $validated) && is_string($validated['company_name']) && trim($validated['company_name']) !== '') {
            $companyPayload['name'] = trim($validated['company_name']);
        }
        if (array_key_exists('support_email', $validated)) {
            $companyPayload['email'] = $validated['support_email'];
        }
        if (array_key_exists('support_phone', $validated)) {
            $companyPayload['phone'] = $validated['support_phone'];
        }

        if ($request->boolean('remove_company_logo')) {
            AppSetting::setValue('company_logo', null);
            $companyPayload['image'] = null;
            $this->syncSnipeSettingsLogo(null);
            $changes['Logo Perusahaan'] = ['from' => 'terpasang', 'to' => '(dihapus)'];
        } elseif ($request->hasFile('company_logo')) {
            $file = $request->file('company_logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'company-logo.'.$ext;

            $toolkitDir = public_path('uploads');
            File::ensureDirectoryExists($toolkitDir);
            File::ensureDirectoryExists($toolkitDir.DIRECTORY_SEPARATOR.'companies');
            $file->move($toolkitDir, $filename);
            @copy($toolkitDir.DIRECTORY_SEPARATOR.$filename, $toolkitDir.DIRECTORY_SEPARATOR.'companies'.DIRECTORY_SEPARATOR.$filename);

            // Salin ke folder uploads Snipe-IT jika tersedia berdampingan
            $snipeUploads = dirname(base_path()).DIRECTORY_SEPARATOR.'snipe-it'.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'uploads';
            if (is_dir(dirname($snipeUploads))) {
                File::ensureDirectoryExists($snipeUploads);
                File::ensureDirectoryExists($snipeUploads.DIRECTORY_SEPARATOR.'companies');
                @copy($toolkitDir.DIRECTORY_SEPARATOR.$filename, $snipeUploads.DIRECTORY_SEPARATOR.$filename);
                @copy($toolkitDir.DIRECTORY_SEPARATOR.$filename, $snipeUploads.DIRECTORY_SEPARATOR.'companies'.DIRECTORY_SEPARATOR.$filename);
            }

            AppSetting::setValue('company_logo', $filename);
            $companyPayload['image'] = $filename;
            $this->syncSnipeSettingsLogo($filename);
            $changes['Logo Perusahaan'] = ['from' => '(sebelumnya)', 'to' => $filename];
        }

        if ($companyPayload !== []) {
            if ($company) {
                $company->update($companyPayload);
            } elseif (! empty($companyPayload['name'])) {
                Company::query()->create($companyPayload);
            }
        }

        if ($changes !== []) {
            $changedFields = implode(', ', array_keys($changes));
            $audit->record(
                action: 'updated',
                entityType: 'app_setting',
                entityId: null,
                entityLabel: 'Konfigurasi Perusahaan & Sistem',
                summary: "Memperbarui konfigurasi: {$changedFields}.",
                changes: $changes,
            );

            return redirect()
                ->route('admin.settings.edit')
                ->with('status', 'Konfigurasi perusahaan dan sistem berhasil disimpan.');
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Tidak ada perubahan yang disimpan.');
    }

    private function syncSnipeSettingsLogo(?string $filename): void
    {
        try {
            if (Schema::hasTable('settings')) {
                DB::table('settings')->update([
                    'logo' => $filename,
                    'brand' => $filename ? 3 : 1,
                    'updated_at' => now(),
                ]);
            }
        } catch (Throwable) {
            // Abaikan saat tabel settings Snipe-IT tidak ada (mis. SQLite test)
        }
    }
}
