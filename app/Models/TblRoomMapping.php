<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TblRoomMapping extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tbl_room_mappings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'home_id',
        'unit_id',
        'multi_unit_id',
        'pType',
        'room_code',
        'allowed_guest_count',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function home()
    {
        return $this->belongsTo(TblHome::class, 'home_id', 'id');
    }

    public function unit()
    {
        return $this->belongsTo(TblHomeUnit::class, 'unit_id', 'id');
    }

    public function multiUnit()
    {
        return $this->belongsTo(TblHomeMultiUnit::class, 'multi_unit_id', 'id');
    }
}
