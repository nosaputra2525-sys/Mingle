<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 20)->unique();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('provider_profiles')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service_title', 150);
            $table->string('customer_name', 100);
            $table->string('customer_contact', 20);
            $table->string('customer_email');
            $table->text('job_details');
            $table->date('deadline');
            $table->unsignedInteger('price');
            $table->string('status', 20)->default('menunggu');
            $table->timestamps();
            $table->index(['provider_id', 'status']);
            $table->index('status');
            $table->index('customer_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
