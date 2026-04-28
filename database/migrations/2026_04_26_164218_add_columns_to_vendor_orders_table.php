<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('vendor_orders', 'vendor_id')) {
                $table->foreignId('vendor_id')->constrained()->cascadeOnDelete()->after('id');
            }
            if (!Schema::hasColumn('vendor_orders', 'user_id')) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete()->after('vendor_id');
            }
            if (!Schema::hasColumn('vendor_orders', 'description')) {
                $table->text('description')->after('user_id');
            }
            if (!Schema::hasColumn('vendor_orders', 'schedule_at')) {
                $table->timestamp('schedule_at')->nullable()->after('description');
            }
            if (!Schema::hasColumn('vendor_orders', 'notes')) {
                $table->text('notes')->nullable()->after('schedule_at');
            }
            if (!Schema::hasColumn('vendor_orders', 'status')) {
                $table->enum('status', ['pending','accepted','in_progress','completed','cancelled'])
                    ->default('pending')->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_id', 'user_id', 'description',
                'schedule_at', 'notes', 'status',
            ]);
        });
    }
};