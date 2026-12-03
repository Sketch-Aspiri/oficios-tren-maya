<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Identificador de la cuenta en el portal; las llamadas del puente localizan por aqui, nunca por correo.
            $table->uuid('portal_user_id')->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['portal_user_id']);
            $table->dropColumn('portal_user_id');
        });
    }
};
