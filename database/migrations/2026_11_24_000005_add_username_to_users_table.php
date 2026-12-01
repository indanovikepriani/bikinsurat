<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->nullable()->after('name');
            });
        }

        DB::table('users')->orderBy('id')->get(['id', 'name', 'email', 'username'])->each(function ($user) {
            if (! empty($user->username)) {
                return;
            }

            $source = $user->email ? Str::before($user->email, '@') : $user->name;
            $base = Str::lower(Str::slug($source, '')) ?: 'pengguna';
            $username = $base;
            $suffix = 1;

            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $base.$suffix;
                $suffix++;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->unique()->change();

            if (Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        DB::table('users')->whereNull('email')->orderBy('id')->get(['id', 'username'])->each(function ($user) {
            $email = ($user->username ?: 'pengguna'.$user->id).'@localhost';

            DB::table('users')->where('id', $user->id)->update(['email' => $email]);
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable(false)->change();
            }

            if (Schema::hasColumn('users', 'username')) {
                $table->dropUnique(['users_username_unique']);
                $table->dropColumn('username');
            }
        });
    }
};
