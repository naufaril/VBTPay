<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('whatsapp_number')->nullable()->after('phone');
            $table->string('block_number')->nullable()->after('whatsapp_number');
            $table->string('house_number')->nullable()->after('block_number');
            $table->string('avatar')->nullable()->after('house_number');
            $table->boolean('is_active')->default(true)->after('avatar');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'whatsapp_number', 'block_number',
                'house_number', 'avatar', 'is_active',
            ]);
        });
    }
};