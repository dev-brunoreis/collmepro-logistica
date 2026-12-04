<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Encrypt Bling OAuth tokens that were stored as plaintext.
     *
     * Idempotent: values that already decrypt are left untouched.
     */
    public function up(): void
    {
        DB::table('bling_tokens')->orderBy('id')->each(function (object $row) {
            $update = [];

            foreach (['access_token', 'refresh_token'] as $column) {
                $value = $row->{$column};

                if ($value === null || $value === '') {
                    continue;
                }

                try {
                    Crypt::decryptString($value);
                } catch (DecryptException) {
                    $update[$column] = Crypt::encryptString($value);
                }
            }

            if ($update !== []) {
                DB::table('bling_tokens')->where('id', $row->id)->update($update);
            }
        });
    }

    /**
     * Decrypting back to plaintext would weaken storage, so this is a no-op.
     */
    public function down(): void
    {
        //
    }
};
