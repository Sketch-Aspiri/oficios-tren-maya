<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oficio_turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oficio_id')->constrained('oficios')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('turnado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('instrucciones')->nullable();
            $table->timestamp('atendido_en')->nullable();
            $table->timestamps();
            $table->unique(['oficio_id', 'user_id']);
        });

        // Un aviso de vencimiento se manda una sola vez por oficio, tipo y dia.
        Schema::create('oficio_avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oficio_id')->constrained('oficios')->cascadeOnDelete();
            $table->string('tipo', 20); // por_vencer | vence_hoy | vencido
            $table->date('fecha');
            $table->timestamps();
            $table->unique(['oficio_id', 'tipo', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oficio_avisos');
        Schema::dropIfExists('oficio_turnos');
    }
};
