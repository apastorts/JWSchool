<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talks', function (Blueprint $table) {
            $table->integer('only_role_id')->nullable();
            $table->string('only_sex')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('talks', function (Blueprint $table) {
            $table->dropColumn(['only_role_id', 'only_sex']);
        });
    }
};
