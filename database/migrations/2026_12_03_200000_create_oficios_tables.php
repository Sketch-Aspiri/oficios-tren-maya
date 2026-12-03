<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estaciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            // Clave del folio de estacion (ej. 23PMO). Sin clave, el folio automatico no se puede generar.
            $table->string('clave', 20)->nullable()->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('estacion_id')->nullable()->after('email')->constrained('estaciones')->nullOnDelete();
            $table->boolean('activo')->default(true)->after('estacion_id');
        });

        // Consecutivo por serie y anio. Se incrementa con bloqueo de fila (FolioService).
        Schema::create('oficio_folios', function (Blueprint $table) {
            $table->id();
            $table->string('serie', 60);
            $table->unsignedSmallInteger('anio');
            $table->unsignedInteger('ultimo')->default(0);
            $table->timestamps();
            $table->unique(['serie', 'anio']);
        });

        Schema::create('oficios', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10); // emitido | recibido
            $table->string('folio', 120)->nullable()->unique(); // solo emitidos
            $table->string('numero_externo', 120)->nullable(); // solo recibidos
            $table->foreignId('estacion_id')->nullable()->constrained('estaciones')->nullOnDelete(); // null = zona
            $table->string('asunto', 300);
            $table->string('remitente', 200)->nullable();
            $table->string('destinatario', 200)->nullable();
            $table->date('fecha_oficio');
            $table->date('fecha_recepcion')->nullable();
            $table->date('fecha_limite')->nullable();
            $table->string('estado', 20)->default('registrado');
            $table->foreignId('responde_a_id')->nullable()->constrained('oficios')->nullOnDelete();
            $table->string('adjunto_ruta')->nullable();
            $table->string('adjunto_nombre')->nullable();
            $table->unsignedInteger('adjunto_tamano')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tipo', 'estado']);
            $table->index('fecha_limite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oficios');
        Schema::dropIfExists('oficio_folios');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estacion_id');
            $table->dropColumn('activo');
        });
        Schema::dropIfExists('estaciones');
    }
};
