<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bưu cục / trung tâm khai thác: các đỉnh của mạng lưới.
        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 20); // hub | post_office
            $table->string('province', 60);
            $table->string('region', 10);
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tuyến vận chuyển: các cạnh có hướng của mạng lưới.
        Schema::create('network_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_office_id')->constrained('offices')->cascadeOnDelete();
            $table->foreignId('to_office_id')->constrained('offices')->cascadeOnDelete();
            $table->unsignedInteger('distance_km');
            $table->decimal('transit_hours', 5, 1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['from_office_id', 'to_office_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_links');
        Schema::dropIfExists('offices');
    }
};
