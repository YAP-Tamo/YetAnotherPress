<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DownloadLead extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'download_id',
        'company',
        'name',
        'email',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function download()
    {
        return $this->belongsTo(Download::class);
    }
}
