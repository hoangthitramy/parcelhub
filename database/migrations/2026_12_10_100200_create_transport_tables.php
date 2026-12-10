<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('driver_id')->constrained('users');
            $table->foreignId('from_office_id')->constrained('offices');
            $table->foreignId('to_office_id')->constrained('offices');
            $table->string('vehicle_plate', 20);
            $table->string('status', 20)->index();
            $table->timestamp('scheduled_at');
            $table->timestamp('departed_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->foreignId('assigned_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('bags', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('origin_office_id')->constrained('offices');
            $table->foreignId('destination_office_id')->constrained('offices');
            $table->foreignId('trip_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->index();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('sealed_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bag_shipment', function (Blueprint $table) {
            $table->foreignId('bag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->primary(['bag_id', 'shipment_id']);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('users');
            $table->string('type', 20);
            $table->unsignedSmallInteger('delay_minutes')->default(0);
            $table->string('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('bag_shipment');
        Schema::dropIfExists('bags');
        Schema::dropIfExists('trips');
    }
};
