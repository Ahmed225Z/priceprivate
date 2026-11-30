<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * رابط خارجي اختياري للمنتج: لو التاجر بيبيع أونلاين، كود QR بيوصّل الزبون لصفحة المنتج في موقعه.
 * الكود نفسه بيفضل بيشاور على رابطنا (/p/{code}) والتحويل بيحصل عندنا، فالملصق المطبوع ما يبطّلش.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('external_url', 500)->nullable()->after('short_description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('external_url');
        });
    }
};
