<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('user_id');
            $table->primary(['user_id', 'role_id']);
        });

        // Everyone keeps the role they had.
        DB::table('role_user')->insertUsing(
            ['user_id', 'role_id'],
            DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')->select('users.id', 'roles.id as role_id')
        );

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role_id');
        });
    }

    /** Only one role fits in the old column, so the first of each person stays. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('role_id')->default(1);
        });

        foreach (DB::table('role_user')->groupBy('user_id')->selectRaw('user_id, min(role_id) as role_id')->get() as $row) {
            DB::table('users')->where('id', $row->user_id)->update(['role_id' => $row->role_id]);
        }

        Schema::dropIfExists('role_user');
    }
};
