<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\Encrypter as EncrypterContract;
use Illuminate\Support\Facades\DB;

final class RotateTwoFactorSecrets extends Command
{
    protected $signature = 'security:rotate-two-factor-secrets {--apply : Re-encrypt the stored values using the active APP_KEY}';

    protected $description = 'Validate or re-encrypt Fortify two-factor secrets after an APP_KEY rotation';

    public function __construct(private readonly EncrypterContract $encrypter)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $activeKey = config('app.key');
        $previousKeys = config('app.previous_keys', []);

        if (! is_string($activeKey) || $activeKey === '' || ! is_array($previousKeys) || $previousKeys === []) {
            $this->components->error('Set a new APP_KEY and at least one APP_PREVIOUS_KEYS value before running this command.');

            return self::FAILURE;
        }

        if (in_array($activeKey, $previousKeys, true)) {
            $this->components->error('APP_KEY must differ from every APP_PREVIOUS_KEYS value.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $processedUsers = 0;
        $users = DB::table('users')
            ->select(['id', 'two_factor_secret', 'two_factor_recovery_codes'])
            ->where(function ($query): void {
                $query->whereNotNull('two_factor_secret')
                    ->orWhereNotNull('two_factor_recovery_codes');
            });

        $rotate = function () use ($users, $apply, &$processedUsers): void {
            $users->chunkById(100, function ($records) use ($apply, &$processedUsers): void {
                foreach ($records as $record) {
                    $updates = [];

                    foreach (['two_factor_secret', 'two_factor_recovery_codes'] as $field) {
                        $ciphertext = $record->{$field};

                        if ($ciphertext !== null) {
                            $updates[$field] = $this->encrypter->encrypt($this->encrypter->decrypt($ciphertext));
                        }
                    }

                    if ($apply && $updates !== []) {
                        DB::table('users')->where('id', $record->id)->update($updates);
                    }

                    $processedUsers++;
                }
            });
        };

        if ($apply) {
            DB::transaction($rotate);
            $this->components->info("Re-encrypted two-factor values for {$processedUsers} users using the active APP_KEY.");
        } else {
            $rotate();
            $this->components->info("Validated two-factor values for {$processedUsers} users. No database values were changed; pass --apply to re-encrypt them.");
        }

        return self::SUCCESS;
    }
}
