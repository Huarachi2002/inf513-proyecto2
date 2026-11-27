<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFaqIdToInteraccionesBotTable extends Migration
{
    public function up()
    {
        Schema::table('interacciones_bot', function (Blueprint $table) {
            $table->foreignId('faq_id')->nullable()->constrained('faqs')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('interacciones_bot', function (Blueprint $table) {
            $table->dropConstrainedForeignId('faq_id');
        });
    }
}
