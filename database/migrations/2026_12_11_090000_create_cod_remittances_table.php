<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mỗi lần bưu tá nộp tiền thu hộ về bưu cục là một phiếu nộp.
        Schema::create('cod_remittances', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('postman_id')->constrained('users');
            $table->foreignId('office_id')->constrained('offices');
            $table->foreignId('received_by')->constrained('users');
            $table->unsignedBigInteger('amount');
            $table->unsignedInteger('shipments_count');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->timestamp('cod_collected_at')->nullable()->after('cod_amount');
            $table->foreignId('cod_collected_by')->nullable()->after('cod_collected_at')->constrained('users');
            $table->foreignId('cod_remittance_id')->nullable()->after('cod_collected_by')->constrained('cod_remittances');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cod_remittance_id');
            $table->dropConstrainedForeignId('cod_collected_by');
            $table->dropColumn('cod_collected_at');
        });
        Schema::dropIfExists('cod_remittances');
    }
};
