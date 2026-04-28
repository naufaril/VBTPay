<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('bill_type', ['air', 'kebersihan', 'keamanan']);
            $table->decimal('base_price', 12, 2);
            $table->enum('rule_type', ['fixed', 'percentage', 'tiered']);
            $table->json('conditions')->nullable();
            $table->decimal('modifier_value', 8, 4)->default(0);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('pricing_rules'); }
};
