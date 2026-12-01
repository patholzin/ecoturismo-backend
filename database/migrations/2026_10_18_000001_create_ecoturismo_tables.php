<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('usuario');
            $t->timestamp('suspended_until')->nullable();
            $t->boolean('suspended_indefinitely')->default(false);
            $t->string('suspension_reason')->nullable();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->text('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('categorias', function (Blueprint $t) {
            $t->id();
            $t->string('nombre')->unique();
            $t->text('descripcion')->nullable();
            $t->timestamps();
        });
        Schema::create('servicios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('categoria_id')->constrained()->restrictOnDelete();
            $t->string('titulo');
            $t->text('descripcion');
            $t->text('detalles')->nullable();
            $t->json('incluye')->nullable();
            $t->string('duracion', 100);
            $t->unsignedInteger('cupo');
            $t->text('imagen')->nullable();
            $t->boolean('es_destacado')->default(false);
            $t->boolean('disponible')->default(true);
            $t->decimal('precio', 10, 2);
            $t->timestamps();
        });
        Schema::create('comentarios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('servicio_id')->constrained()->cascadeOnDelete();
            $t->text('contenido');
            $t->timestamps();
        });
        Schema::create('favoritos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('servicio_id')->constrained()->cascadeOnDelete();
            $t->unique(['usuario_id', 'servicio_id']);
            $t->timestamps();
        });
        Schema::create('reservaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('servicio_id')->constrained()->restrictOnDelete();
            $t->decimal('precio_pagado', 12, 2);
            $t->string('metodo_pago');
            $t->string('tarjeta_ultimos4', 4)->nullable();
            $t->string('referencia_pago')->unique();
            $t->string('referencia_efectivo')->nullable();
            $t->string('referencia_reembolso')->nullable();
            $t->string('motivo_cancelacion')->nullable();
            $t->string('estado')->default('pendiente');
            $t->date('fecha_reservacion');
            $t->unsignedInteger('numero_personas');
            foreach (['pagado_at', 'confirmado_at', 'completado_at', 'cancelado_at', 'eliminado_at'] as $column) {
                $t->timestamp($column)->nullable();
            }
            $t->index(['servicio_id', 'fecha_reservacion', 'estado']);
            $t->timestamps();
        });
        Schema::create('resenas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('servicio_id')->constrained()->cascadeOnDelete();
            $t->foreignId('reservacion_id')->nullable()->constrained('reservaciones')->nullOnDelete();
            $t->unsignedTinyInteger('calificacion');
            $t->text('comentario')->nullable();
            $t->unique(['usuario_id', 'servicio_id']);
            $t->timestamps();
        });
        Schema::create('notificaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('tipo')->default('sistema');
            $t->string('titulo');
            $t->text('mensaje');
            $t->json('data')->nullable();
            $t->timestamp('leida_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notificaciones', 'resenas', 'reservaciones', 'favoritos', 'comentarios', 'servicios', 'categorias', 'personal_access_tokens'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'suspended_until', 'suspended_indefinitely', 'suspension_reason']));
    }
};
