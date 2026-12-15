<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    public const STATUSES = [
        'new' => '未対応',
        'in_progress' => '対応中',
        'done' => '対応完了',
    ];

    public const CATEGORIES = [
        'general' => '一般的なお問い合わせ',
        'product' => '製品・サービスについて',
        'quote' => 'お見積り・ご依頼',
        'media' => '取材・メディア掲載',
        'recruit' => '採用について',
    ];

    protected $fillable = [
        'company',
        'name',
        'email',
        'phone',
        'category',
        'subject',
        'message',
        'status',
        'admin_note',
        'ip_address',
        'lang',
    ];
}
