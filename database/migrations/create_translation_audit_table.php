
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('translation_audit', function (Blueprint $t) {
            $t->id();
            $t->string('locale');
            $t->string('group')->nullable();
            $t->string('key');
            $t->longText('old_value')->nullable();
            $t->longText('new_value')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('path');
            $t->timestamp('committed_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_audit');
    }
};
