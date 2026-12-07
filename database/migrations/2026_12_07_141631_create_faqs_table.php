<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('faqs')->insert([
            [
                'question' => 'What kind of photos should I send?',
                'answer' => 'Choose up to three clear portrait photos in JPG, PNG or WEBP format. Good lighting, a sharp focus, and a simple background help us create the best result.',
                'sort_order' => 1,
                'is_published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'question' => 'What happens after I pay?',
                'answer' => 'You are sent directly to the upload page. There you can provide your photos, name, and email address so our team can review the submission.',
                'sort_order' => 2,
                'is_published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'question' => 'When do I receive my GIF?',
                'answer' => 'After our team approves your photos and the holographic conversion is complete, we send you a GIF preview. We will contact you if we need anything else.',
                'sort_order' => 3,
                'is_published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
