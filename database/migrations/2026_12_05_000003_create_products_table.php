<?php

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('name', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->decimal('compare_at_price', 12, 2)->nullable();
            $table->decimal('cost_price', 12, 2)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('size', 50)->index();
            $table->string('condition', 30)->default(ProductCondition::Good->value)->index();
            $table->text('flaws_notes')->nullable();
            $table->json('measurements')->nullable();
            $table->unsignedInteger('stock_quantity')->default(1);
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->boolean('is_unique')->default(true);
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status', 30)->default(ProductStatus::Draft->value)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category_id']);
            $table->index(['status', 'is_featured']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
