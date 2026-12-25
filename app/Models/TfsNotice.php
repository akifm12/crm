<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One EOCN / UN list-change notice, with every listed name. */
class TfsNotice extends Model
{
    protected $guarded = [];

    protected $casts = ['entries' => 'array', 'notice_date' => 'date', 'received_at' => 'datetime'];

    public function scans() { return $this->hasMany(TfsScan::class); }

    public function listUpdated(): bool { return $this->list_status === 'verified'; }
}
