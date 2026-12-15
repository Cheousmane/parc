<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_changes', function (Blueprint $table) {
            $table->id();
            $table->string('equipment_type'); // clavier, souris, écran, imprimante, connecteurs, autre
            $table->string('equipment_name'); // désignation du nouveau matériel
            $table->string('brand')->nullable(); // marque
            $table->string('model')->nullable(); // modèle
            $table->string('serial_number')->nullable(); // numéro de série
            $table->string('previous_equipment_name')->nullable(); // ancien matériel
            $table->string('previous_serial_number')->nullable(); // ancien numéro de série
            $table->text('replacement_reason'); // motif: défaut, usure, besoin nouveau, autre
            $table->dateTime('change_date'); // date/heure du changement
            $table->string('changed_by'); // utilisateur/technicien
            $table->string('location')->nullable(); // bureau/lieu
            $table->text('notes')->nullable(); // observations
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('validated_by')->nullable(); // validateur
            $table->dateTime('validated_at')->nullable(); // date validation
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_changes');
    }
};
