<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'name')) {
                $table->string('name')->after('id');
            }
            if (!Schema::hasColumn('vendors', 'user_id')) {
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->after('name');
            }
            if (!Schema::hasColumn('vendors', 'category')) {
                $table->string('category')->default('lainnya')->after('user_id');
            }
            if (!Schema::hasColumn('vendors', 'description')) {
                $table->text('description')->nullable()->after('category');
            }
            if (!Schema::hasColumn('vendors', 'phone')) {
                $table->string('phone')->nullable()->after('description');
            }
            if (!Schema::hasColumn('vendors', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('vendors', 'whatsapp_number')) {
                $table->string('whatsapp_number')->nullable()->after('email');
            }
            if (!Schema::hasColumn('vendors', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('whatsapp_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn([
                'name', 'user_id', 'category', 'description',
                'phone', 'email', 'whatsapp_number', 'is_active',
            ]);
        });
    }
};