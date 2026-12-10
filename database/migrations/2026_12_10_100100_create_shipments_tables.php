<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');

            $table->string('sender_name');
            $table->string('sender_phone', 20);
            $table->string('sender_address');
            $table->string('receiver_name');
            $table->string('receiver_phone', 20);
            $table->string('receiver_address');

            $table->foreignId('origin_office_id')->constrained('offices');
            $table->foreignId('destination_office_id')->constrained('offices');
            $table->foreignId('current_office_id')->nullable()->constrained('offices');

            $table->unsignedInteger('weight_grams');
            $table->unsignedSmallInteger('length_cm')->default(0);
            $table->unsignedSmallInteger('width_cm')->default(0);
            $table->unsignedSmallInteger('height_cm')->default(0);
            $table->string('service', 20);
            $table->string('content')->nullable();
            $table->unsignedBigInteger('cod_amount')->default(0);
            $table->unsignedBigInteger('declared_value')->default(0);

            // Cước chốt lúc tạo/sửa đơn; đổi bảng giá sau đó không ảnh hưởng đơn cũ.
            $table->unsignedInteger('chargeable_weight_grams');
            $table->unsignedBigInteger('shipping_fee');
            $table->unsignedBigInteger('cod_fee');
            $table->unsignedBigInteger('insurance_fee');
            $table->unsignedBigInteger('total_fee');

            // Tuyến và giờ giao dự kiến tính lúc tạo đơn.
            $table->json('planned_route');
            $table->timestamp('predicted_delivery_at');

            $table->string('status', 20)->index();
            $table->boolean('is_return')->default(false);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->string('note')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        // Nhật ký hành trình, nguồn dữ liệu cho tra cứu.
        Schema::create('shipment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->foreignId('office_id')->nullable()->constrained('offices');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('description');
            $table->timestamp('occurred_at')->index();
        });

        // Phân công thu gom / phát cho bưu tá.
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('postman_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->string('type', 20);
            $table->string('result', 20)->nullable(); // done | failed
            $table->string('failure_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['postman_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('shipments');
    }
};
