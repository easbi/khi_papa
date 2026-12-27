<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * API general KHI v1:
 * - daily_activity.source + external_id untuk penanda sumber dan
 *   anti-dobel (unique per nip + source + external_id).
 * - personal_access_tokens.expires_at supaya token login API bisa
 *   diberi masa berlaku (Sanctum 3).
 *
 * Idempotent: aman dijalankan ulang dan aman bila kolom sudah ada
 * (skema live KHI sebagian dibuat di luar migration).
 */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('daily_activity')) {
            Schema::table('daily_activity', function (Blueprint $table) {
                if (! Schema::hasColumn('daily_activity', 'source')) {
                    $table->string('source', 50)->nullable();
                }
                if (! Schema::hasColumn('daily_activity', 'external_id')) {
                    $table->string('external_id', 100)->nullable();
                }
            });

            try {
                Schema::table('daily_activity', function (Blueprint $table) {
                    $table->unique(
                        ['nip', 'source', 'external_id'],
                        'daily_activity_nip_source_external_unique'
                    );
                });
            } catch (QueryException $e) {
                // Index sudah ada dari menjalankan migrasi sebelumnya.
            }
        }

        if (Schema::hasTable('personal_access_tokens')
            && ! Schema::hasColumn('personal_access_tokens', 'expires_at')) {
            Schema::table('personal_access_tokens', function (Blueprint $table) {
                $table->timestamp('expires_at')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('daily_activity')) {
            try {
                Schema::table('daily_activity', function (Blueprint $table) {
                    $table->dropUnique('daily_activity_nip_source_external_unique');
                });
            } catch (QueryException $e) {
                // Index tidak ada, tidak ada yang perlu dihapus.
            }

            Schema::table('daily_activity', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('daily_activity', 'external_id')) {
                    $columns[] = 'external_id';
                }
                if (Schema::hasColumn('daily_activity', 'source')) {
                    $columns[] = 'source';
                }
                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('personal_access_tokens')
            && Schema::hasColumn('personal_access_tokens', 'expires_at')) {
            Schema::table('personal_access_tokens', function (Blueprint $table) {
                $table->dropColumn('expires_at');
            });
        }
    }
};
