<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->string('visibility', 20)->default('company')->after('category');
            $table->timestamp('archived_at')->nullable()->after('size_bytes');
            $table->index(['visibility', 'archived_at']);
        });

        Schema::create('department_document', function (Blueprint $table): void {
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->primary(['department_id', 'document_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department_document');

        Schema::table('documents', function (Blueprint $table): void {
            $table->dropIndex(['visibility', 'archived_at']);
            $table->dropColumn(['visibility', 'archived_at']);
        });
    }
};
