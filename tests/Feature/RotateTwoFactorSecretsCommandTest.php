<?php

use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter as EncrypterContract;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;

test('validates and re-encrypts Fortify two-factor values with the active application key', function () {
    $oldKey = random_bytes(32);
    $newKey = random_bytes(32);
    $oldEncrypter = new Encrypter($oldKey, 'AES-256-CBC');
    $newEncrypter = (new Encrypter($newKey, 'AES-256-CBC'))->previousKeys([$oldKey]);
    $user = User::factory()->create();
    $secret = 'fortify-two-factor-secret';
    $recoveryCodes = json_encode(['recovery-code-one', 'recovery-code-two'], JSON_THROW_ON_ERROR);

    DB::table('users')->where('id', $user->id)->update([
        'two_factor_secret' => $oldEncrypter->encrypt($secret),
        'two_factor_recovery_codes' => $oldEncrypter->encrypt($recoveryCodes),
    ]);

    config()->set('app.key', $newKey);
    config()->set('app.previous_keys', [$oldKey]);
    $this->app->instance(EncrypterContract::class, $newEncrypter);

    $original = DB::table('users')->where('id', $user->id)->first();

    $this->artisan('security:rotate-two-factor-secrets')
        ->expectsOutputToContain('No database values were changed')
        ->assertSuccessful();

    $afterDryRun = DB::table('users')->where('id', $user->id)->first();

    expect($afterDryRun->two_factor_secret)->toBe($original->two_factor_secret)
        ->and($afterDryRun->two_factor_recovery_codes)->toBe($original->two_factor_recovery_codes);

    $this->artisan('security:rotate-two-factor-secrets', ['--apply' => true])
        ->expectsOutputToContain('Re-encrypted two-factor values')
        ->assertSuccessful();

    $rotated = DB::table('users')->where('id', $user->id)->first();
    $newKeyOnlyEncrypter = new Encrypter($newKey, 'AES-256-CBC');

    expect($rotated->two_factor_secret)->not->toBe($original->two_factor_secret)
        ->and($rotated->two_factor_recovery_codes)->not->toBe($original->two_factor_recovery_codes)
        ->and($newKeyOnlyEncrypter->decrypt($rotated->two_factor_secret))->toBe($secret)
        ->and($newKeyOnlyEncrypter->decrypt($rotated->two_factor_recovery_codes))->toBe($recoveryCodes);
});
