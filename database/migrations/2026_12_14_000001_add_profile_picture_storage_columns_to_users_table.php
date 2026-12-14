<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'profile_picture')) {
                $table->string('profile_picture')->nullable()->after('password');
            }

            if (!Schema::hasColumn('users', 'profile_picture_data')) {
                $table->mediumText('profile_picture_data')->nullable()->after('profile_picture');
            }

            if (!Schema::hasColumn('users', 'profile_picture_mime')) {
                $table->string('profile_picture_mime', 100)->nullable()->after('profile_picture_data');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('users', 'profile_picture_mime') ? 'profile_picture_mime' : null,
                Schema::hasColumn('users', 'profile_picture_data') ? 'profile_picture_data' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

