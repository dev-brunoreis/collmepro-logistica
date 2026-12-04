<?php

namespace Tests\Unit\Models;

use App\Models\BlingToken;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BlingTokenEncryptionTest extends TestCase
{
    public function test_tokens_are_not_stored_in_plaintext(): void
    {
        $token = BlingToken::create([
            'account_type' => 'pro',
            'access_token' => 'plain_access_token',
            'refresh_token' => 'plain_refresh_token',
            'expires_at' => now()->addHours(6),
        ]);

        $raw = DB::table('bling_tokens')->where('id', $token->id)->first();

        $this->assertNotSame('plain_access_token', $raw->access_token);
        $this->assertNotSame('plain_refresh_token', $raw->refresh_token);
        $this->assertSame('plain_access_token', Crypt::decryptString($raw->access_token));
        $this->assertSame('plain_refresh_token', Crypt::decryptString($raw->refresh_token));
    }

    public function test_model_returns_decrypted_values(): void
    {
        BlingToken::create([
            'account_type' => 'pro',
            'access_token' => 'plain_access_token',
            'refresh_token' => 'plain_refresh_token',
            'expires_at' => now()->addHours(6),
        ]);

        $token = BlingToken::where('account_type', 'pro')->first();

        $this->assertSame('plain_access_token', $token->access_token);
        $this->assertSame('plain_refresh_token', $token->refresh_token);
    }

    public function test_legacy_plaintext_rows_are_still_readable(): void
    {
        DB::table('bling_tokens')->insert([
            'account_type' => 'atacadista',
            'access_token' => 'legacy_access_token',
            'refresh_token' => 'legacy_refresh_token',
            'expires_at' => now()->addHours(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = BlingToken::where('account_type', 'atacadista')->first();

        $this->assertSame('legacy_access_token', $token->access_token);
        $this->assertSame('legacy_refresh_token', $token->refresh_token);
    }

    public function test_null_refresh_token_stays_null(): void
    {
        BlingToken::create([
            'account_type' => 'pro',
            'access_token' => 'plain_access_token',
            'expires_at' => now()->addHours(6),
        ]);

        $this->assertNull(BlingToken::where('account_type', 'pro')->first()->refresh_token);
    }

    public function test_migration_encrypts_legacy_rows_and_is_idempotent(): void
    {
        DB::table('bling_tokens')->insert([
            'account_type' => 'pro',
            'access_token' => 'legacy_access_token',
            'refresh_token' => 'legacy_refresh_token',
            'expires_at' => now()->addHours(6),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_03_000000_encrypt_existing_bling_tokens.php');

        $migration->up();
        $first = DB::table('bling_tokens')->where('account_type', 'pro')->first();

        $this->assertSame('legacy_access_token', Crypt::decryptString($first->access_token));
        $this->assertSame('legacy_refresh_token', Crypt::decryptString($first->refresh_token));

        // A second run must not double-encrypt.
        $migration->up();
        $second = DB::table('bling_tokens')->where('account_type', 'pro')->first();

        $this->assertSame($first->access_token, $second->access_token);
        $this->assertSame($first->refresh_token, $second->refresh_token);
    }

    public function test_update_or_create_token_rewrites_legacy_row_encrypted(): void
    {
        DB::table('bling_tokens')->insert([
            'account_type' => 'pro',
            'access_token' => 'legacy_access_token',
            'refresh_token' => 'legacy_refresh_token',
            'expires_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        BlingToken::updateOrCreateToken('pro', 'new_access_token', 'new_refresh_token', 3600);

        $raw = DB::table('bling_tokens')->where('account_type', 'pro')->first();

        $this->assertSame('new_access_token', Crypt::decryptString($raw->access_token));
        $this->assertSame('new_refresh_token', Crypt::decryptString($raw->refresh_token));
    }
}
