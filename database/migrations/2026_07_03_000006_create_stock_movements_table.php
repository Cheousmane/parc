<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('movement_type'); // entree, sortie, retour, transfert, reparation, retour_reparation, reforme
            $table->integer('quantity')->default(1);
            $table->text('reason')->nullable();
            $table->string('reference_type')->nullable(); // bon_livraison, facture, bon_sortie
            $table->string('reference_number')->nullable();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('from_assignee')->nullable();
            $table->string('to_assignee')->nullable();
            $table->string('performed_by')->nullable();
            $table->timestamp('movement_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('movement_type');
            $table->index('movement_date');
            $table->index('reference_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
