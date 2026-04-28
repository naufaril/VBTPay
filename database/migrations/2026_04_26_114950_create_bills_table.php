<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['air', 'kebersihan', 'keamanan', 'lainnya']);
            $table->decimal('base_amount', 12, 2);
            $table->decimal('dynamic_amount', 12, 2)->nullable();
            $table->decimal('final_amount', 12, 2);
            $table->integer('billing_month');
            $table->integer('billing_year');
            $table->date('due_date');
            $table->enum('status', ['unpaid', 'paid', 'overdue', 'waived'])->default('unpaid');
            $table->string('invoice_number')->unique();
            $table->json('pricing_breakdown')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('bills'); }
};