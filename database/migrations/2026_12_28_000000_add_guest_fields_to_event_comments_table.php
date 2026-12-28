<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ゲスト（未ログイン）コメント対応:
     * user_id を nullable にし、ゲスト名と削除用トークン（ハッシュ）を追加する
     */
    public function up()
    {
        DB::statement("ALTER TABLE event_comments MODIFY user_id BIGINT UNSIGNED NULL");

        Schema::table("event_comments", function (Blueprint $table) {
            $table->string("guest_name", 50)->nullable()->after("user_id");
            $table->string("delete_token", 64)->nullable()->after("guest_name");
        });
    }

    public function down()
    {
        Schema::table("event_comments", function (Blueprint $table) {
            $table->dropColumn(["guest_name", "delete_token"]);
        });

        DB::statement("ALTER TABLE event_comments MODIFY user_id BIGINT UNSIGNED NOT NULL");
    }
};
